// Generator QR Code ISO/IEC 18004 (Byte mode, EC Level M, Versi 1-9) tanpa dependensi eksternal
(function (global) {
  'use strict';

  var EXP = new Array(512);
  var LOG = new Array(256);
  (function initGF() {
    var x = 1;
    for (var i = 0; i < 255; i++) {
      EXP[i] = x;
      EXP[i + 255] = x;
      LOG[x] = i;
      x <<= 1;
      if (x & 256) x ^= 0x11d;
    }
    LOG[0] = 0;
  })();

  function gfMul(a, b) {
    return (a === 0 || b === 0) ? 0 : EXP[LOG[a] + LOG[b]];
  }

  function rsGeneratorPoly(deg) {
    var poly = [1];
    for (var i = 0; i < deg; i++) {
      var next = new Array(poly.length + 1).fill(0);
      var factor = EXP[i];
      for (var j = 0; j < poly.length; j++) {
        next[j] ^= poly[j];
        next[j + 1] ^= gfMul(poly[j], factor);
      }
      poly = next;
    }
    return poly;
  }

  function rsRemainder(data, ecCount) {
    var gen = rsGeneratorPoly(ecCount);
    var res = data.slice();
    for (var i = 0; i < ecCount; i++) res.push(0);
    for (var k = 0; k < data.length; k++) {
      var coef = res[k];
      if (coef !== 0) {
        for (var j = 1; j < gen.length; j++) {
          res[k + j] ^= gfMul(gen[j], coef);
        }
      }
    }
    return res.slice(data.length);
  }

  // [totalCodewords, ecPerBlock, blockDataLengths] untuk EC Level M
  var VERSIONS = {
    1: [26, 10, [16]],
    2: [44, 16, [28]],
    3: [70, 26, [44]],
    4: [100, 18, [32, 32]],
    5: [134, 24, [43, 43]],
    6: [172, 16, [27, 27, 27, 27]],
    7: [196, 18, [31, 31, 31, 31]],
    8: [242, 22, [38, 38, 39, 39]],
    9: [292, 22, [36, 36, 36, 37, 37]]
  };

  var ALIGN = {
    1: [],
    2: [6, 18],
    3: [6, 22],
    4: [6, 26],
    5: [6, 30],
    6: [6, 34],
    7: [6, 22, 38],
    8: [6, 24, 42],
    9: [6, 26, 46]
  };

  var VERSION_BITS = {
    7: 0x07C94,
    8: 0x085BC,
    9: 0x09A99
  };

  function toUtf8Bytes(str) {
    if (typeof TextEncoder !== 'undefined') {
      return Array.from(new TextEncoder().encode(str));
    }
    var out = [];
    for (var i = 0; i < str.length; i++) {
      out.push(str.charCodeAt(i) & 0xff);
    }
    return out;
  }

  function chooseVersion(byteLen) {
    for (var v = 1; v <= 9; v++) {
      var cap = VERSIONS[v][2].reduce(function (a, b) { return a + b; }, 0);
      if (byteLen + 2 <= cap) return v;
    }
    throw new Error('Data QR terlalu panjang');
  }

  function buildCodewords(bytes, version) {
    var spec = VERSIONS[version];
    var ecPerBlock = spec[1];
    var blockSizes = spec[2];
    var dataCap = blockSizes.reduce(function (a, b) { return a + b; }, 0);

    var bits = [];
    function pushBits(val, len) {
      for (var i = len - 1; i >= 0; i--) {
        bits.push((val >>> i) & 1);
      }
    }

    pushBits(4, 4); // Byte mode
    pushBits(bytes.length, 8);
    for (var i = 0; i < bytes.length; i++) pushBits(bytes[i], 8);

    var maxBits = dataCap * 8;
    var term = Math.min(4, maxBits - bits.length);
    pushBits(0, term);
    while (bits.length % 8 !== 0) bits.push(0);

    var dataBytes = [];
    for (var b = 0; b < bits.length; b += 8) {
      var val = 0;
      for (var k = 0; k < 8; k++) val = (val << 1) | bits[b + k];
      dataBytes.push(val);
    }

    var pad = [0xec, 0x11];
    var pi = 0;
    while (dataBytes.length < dataCap) {
      dataBytes.push(pad[pi++ % 2]);
    }

    var blocks = [];
    var ecBlocks = [];
    var off = 0;
    var maxLen = 0;
    for (var idx = 0; idx < blockSizes.length; idx++) {
      var len = blockSizes[idx];
      if (len > maxLen) maxLen = len;
      var blk = dataBytes.slice(off, off + len);
      off += len;
      blocks.push(blk);
      ecBlocks.push(rsRemainder(blk, ecPerBlock));
    }

    var finalBytes = [];
    for (var c = 0; c < maxLen; c++) {
      for (var r = 0; r < blocks.length; r++) {
        if (c < blocks[r].length) finalBytes.push(blocks[r][c]);
      }
    }
    for (var e = 0; e < ecPerBlock; e++) {
      for (var rb = 0; rb < ecBlocks.length; rb++) {
        finalBytes.push(ecBlocks[rb][e]);
      }
    }
    return finalBytes;
  }

  function formatBits(mask) {
    // EC Level M = 00 -> data = (0 << 3) | mask = mask
    var data = mask & 7;
    var rem = data << 10;
    for (var i = 14; i >= 10; i--) {
      if ((rem >>> i) & 1) rem ^= 0x537 << (i - 10);
    }
    return ((data << 10) | rem) ^ 0x5412;
  }

  function maskFn(m, r, c) {
    switch (m) {
      case 0: return (r + c) % 2 === 0;
      case 1: return r % 2 === 0;
      case 2: return c % 3 === 0;
      case 3: return (r + c) % 3 === 0;
      case 4: return (Math.floor(r / 2) + Math.floor(c / 3)) % 2 === 0;
      case 5: return ((r * c) % 2) + ((r * c) % 3) === 0;
      case 6: return (((r * c) % 2) + ((r * c) % 3)) % 2 === 0;
      case 7: return (((r + c) % 2) + ((r * c) % 3)) % 2 === 0;
    }
    return false;
  }

  function penalty(mat, size) {
    var score = 0;
    var r, c, run, last;
    for (r = 0; r < size; r++) {
      run = 1; last = mat[r][0];
      for (c = 1; c < size; c++) {
        if (mat[r][c] === last) {
          run++;
        } else {
          if (run >= 5) score += 3 + (run - 5);
          run = 1; last = mat[r][c];
        }
      }
      if (run >= 5) score += 3 + (run - 5);
    }
    for (c = 0; c < size; c++) {
      run = 1; last = mat[0][c];
      for (r = 1; r < size; r++) {
        if (mat[r][c] === last) {
          run++;
        } else {
          if (run >= 5) score += 3 + (run - 5);
          run = 1; last = mat[r][c];
        }
      }
      if (run >= 5) score += 3 + (run - 5);
    }
    for (r = 0; r < size - 1; r++) {
      for (c = 0; c < size - 1; c++) {
        var v = mat[r][c];
        if (v === mat[r][c + 1] && v === mat[r + 1][c] && v === mat[r + 1][c + 1]) score += 3;
      }
    }
    var dark = 0;
    for (r = 0; r < size; r++) {
      for (c = 0; c < size; c++) if (mat[r][c]) dark++;
    }
    var pct = Math.abs((dark * 100) / (size * size) - 50);
    score += Math.floor(pct / 5) * 10;
    return score;
  }

  function makeMatrix(text) {
    var bytes = toUtf8Bytes(text);
    var version = chooseVersion(bytes.length);
    var codewords = buildCodewords(bytes, version);
    var size = 17 + 4 * version;

    var base = Array.from({ length: size }, function () { return new Array(size).fill(0); });
    var isFunc = Array.from({ length: size }, function () { return new Array(size).fill(false); });

    function setFunc(r, c, v) {
      if (r >= 0 && r < size && c >= 0 && c < size) {
        base[r][c] = v ? 1 : 0;
        isFunc[r][c] = true;
      }
    }

    function drawFinder(r0, c0) {
      for (var dr = -1; dr <= 7; dr++) {
        for (var dc = -1; dc <= 7; dc++) {
          var inBox = dr >= 0 && dr <= 6 && dc >= 0 && dc <= 6;
          var onEdge = dr === 0 || dr === 6 || dc === 0 || dc === 6;
          var inCenter = dr >= 2 && dr <= 4 && dc >= 2 && dc <= 4;
          setFunc(r0 + dr, c0 + dc, inBox && (onEdge || inCenter));
        }
      }
    }

    drawFinder(0, 0);
    drawFinder(0, size - 7);
    drawFinder(size - 7, 0);

    for (var i = 8; i < size - 8; i++) {
      setFunc(6, i, i % 2 === 0);
      setFunc(i, 6, i % 2 === 0);
    }

    setFunc(size - 8, 8, 1);

    var coords = ALIGN[version];
    for (var ai = 0; ai < coords.length; ai++) {
      for (var aj = 0; aj < coords.length; aj++) {
        var ar = coords[ai], ac = coords[aj];
        if (isFunc[ar][ac]) continue;
        for (var dr = -2; dr <= 2; dr++) {
          for (var dc = -2; dc <= 2; dc++) {
            var edge = Math.max(Math.abs(dr), Math.abs(dc)) === 2;
            var center = dr === 0 && dc === 0;
            setFunc(ar + dr, ac + dc, edge || center);
          }
        }
      }
    }

    for (var f = 0; f <= 8; f++) {
      if (f !== 6) {
        setFunc(8, f, 0);
        setFunc(f, 8, 0);
      }
    }
    for (var f2 = 0; f2 < 8; f2++) {
      setFunc(8, size - 1 - f2, 0);
      if (f2 < 7) setFunc(size - 1 - f2, 8, 0);
    }

    if (version >= 7) {
      var vbits = VERSION_BITS[version];
      for (var vb = 0; vb < 18; vb++) {
        var bit = (vbits >>> vb) & 1;
        var vr = Math.floor(vb / 3);
        var vc = size - 11 + (vb % 3);
        setFunc(vr, vc, bit);
        setFunc(vc, vr, bit);
      }
    }

    var bitIdx = 0;
    var totalBits = codewords.length * 8;
    var up = true;
    for (var col = size - 1; col > 0; col -= 2) {
      if (col === 6) col--;
      for (var step = 0; step < size; step++) {
        var row = up ? (size - 1 - step) : step;
        for (var dx = 0; dx < 2; dx++) {
          var cc = col - dx;
          if (!isFunc[row][cc]) {
            var bVal = 0;
            if (bitIdx < totalBits) {
              bVal = (codewords[bitIdx >>> 3] >>> (7 - (bitIdx & 7))) & 1;
              bitIdx++;
            }
            base[row][cc] = bVal;
          }
        }
      }
      up = !up;
    }

    var bestMask = 0;
    var bestScore = Infinity;
    var bestMat = null;

    for (var m = 0; m < 8; m++) {
      var mat = base.map(function (rowArr) { return rowArr.slice(); });
      for (var r = 0; r < size; r++) {
        for (var c = 0; c < size; c++) {
          if (!isFunc[r][c] && maskFn(m, r, c)) {
            mat[r][c] ^= 1;
          }
        }
      }

      var fmt = formatBits(m);
      for (var k = 0; k < 15; k++) {
        var fb = (fmt >>> k) & 1;
        if (k < 6) mat[k][8] = fb;
        else if (k === 6) mat[7][8] = fb;
        else if (k === 7) mat[8][8] = fb;
        else if (k === 8) mat[8][7] = fb;
        else mat[8][14 - k] = fb;

        if (k < 8) mat[8][size - 1 - k] = fb;
        else mat[size - 15 + k][8] = fb;
      }

      var sc = penalty(mat, size);
      if (sc < bestScore) {
        bestScore = sc;
        bestMask = m;
        bestMat = mat;
      }
    }

    return { matrix: bestMat, size: size, mask: bestMask };
  }

  global.LokerinQR = {
    renderSvg: function (el, text) {
      if (!el) return;
      var qr = makeMatrix(String(text));
      var quiet = 4;
      var dim = qr.size + quiet * 2;
      var parts = [];
      for (var r = 0; r < qr.size; r++) {
        for (var c = 0; c < qr.size; c++) {
          if (qr.matrix[r][c]) {
            parts.push('M' + (c + quiet) + ',' + (r + quiet) + 'h1v1h-1z');
          }
        }
      }
      el.innerHTML =
        '<svg viewBox="0 0 ' + dim + ' ' + dim + '" width="220" height="220" shape-rendering="crispEdges" role="img" aria-label="Kode QRIS">' +
        '<rect width="' + dim + '" height="' + dim + '" fill="#ffffff"/>' +
        '<path d="' + parts.join('') + '" fill="#0f172a"/>' +
        '</svg>';
    }
  };
})(window);
