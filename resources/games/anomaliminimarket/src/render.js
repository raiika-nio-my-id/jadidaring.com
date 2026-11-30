/* Anomali Mini Market v2 renderer: pure 2D counter scene & modular flat-2D characters. window.AR */
(function (root) {
'use strict';

var TAU = Math.PI * 2;
function clamp(v, a, b) { return v < a ? a : v > b ? b : v; }
function lerp(a, b, t) { return a + (b - a) * t; }
function hx(c) { var n = parseInt(c.slice(1), 16); return [n >> 16, (n >> 8) & 255, n & 255]; }
function mix(a, b, t) {
  var A = hx(a), B = hx(b);
  return 'rgb(' + Math.round(lerp(A[0], B[0], t)) + ',' + Math.round(lerp(A[1], B[1], t)) + ',' + Math.round(lerp(A[2], B[2], t)) + ')';
}
function hash(k) {
  var x = Math.imul(k ^ 0x9e3779b9, 0x85ebca6b);
  x ^= x >>> 13;
  x = Math.imul(x, 0xc2b2ae35);
  x ^= x >>> 16;
  return (x >>> 0) / 4294967296;
}

/* Limited ~16-color night palette (ADDENDUM): every character and prop draws from PAL + mix() */
var PAL = {
  ink: '#140c14',
  night0: '#110c19',
  night1: '#1d152a',
  wall: '#2c213d',
  wallHi: '#3d2f52',
  floorA: '#352a42',
  floorB: '#2a2136',
  cream: '#f2e6d0',
  wood: '#8c6442',
  amber: '#e8b84a',
  red: '#c83a3a',
  brightRed: '#ff3838',
  green: '#2d8a4e',
  mint: '#3ecf8e',
  fridge: '#3a546a',
  ice: '#98def2'
};

var PANTS = ['#2a2438', '#3e3850', '#1c2436', '#2e2a26', '#33283e'];
function pantsOf(shirt, isP) {
  var k = isP ? 1 : 0;
  var s = String(shirt || '');
  for (var i = 0; i < s.length; i++) k += s.charCodeAt(i);
  var p = PANTS[k % PANTS.length];
  if (p === shirt) p = PANTS[(k + 1) % PANTS.length];
  return p;
}

var GREY = '#9a9590';
var POLISI = '#8a6a3e';
var JEANS = '#2c3f66';
var SKIRT = ['#7a2a3a', '#2f4f7a', '#5a3a6a', '#3a5a3a'];

function hairCol(tr) {
  return tr.face && tr.face.band === 'tua' && !tr.wrong ? mix(tr.hair, GREY, 0.55) : tr.hair;
}
function hijabCol(tr) {
  return tr.wrong ? '#18c8d0' : (tr.face && tr.face.hijabCol ? tr.face.hijabCol : '#7a3a5a');
}

/* Modular flat-2D face with thick ink outline and one cel shade tone */
function drawFace(c, x, y, r, tr, o) {
  o = o || {};
  var f = tr.face || {}, hc = hairCol(tr), side = o.side || 0, small = r < 11;
  var ol = PAL.ink, lw = Math.max(1.2, r * 0.14);
  var hs = f.cut || f.hair || 'cepak', hij = hs === 'hijab', gl = f.glasses || 'none';
  var acc = f.acc || 'none';
  var headShape = f.head || 'oval';
  c.save();
  c.lineCap = 'round';
  c.lineJoin = 'round';

  if (o.layer !== 'front') {
    if (hij) {
      c.fillStyle = hijabCol(tr);
      c.strokeStyle = ol;
      c.lineWidth = lw;
      c.beginPath();
      c.moveTo(x - r * 1.35, y + r * 1.5);
      c.quadraticCurveTo(x - r * 1.45, y - r * 1.32, x, y - r * 1.35);
      c.quadraticCurveTo(x + r * 1.45, y - r * 1.32, x + r * 1.35, y + r * 1.5);
      c.closePath();
      c.fill();
      c.stroke();
    } else if (hs === 'panjang') {
      c.fillStyle = hc;
      c.strokeStyle = ol;
      c.lineWidth = lw;
      c.beginPath();
      c.ellipse(x, y + r * 0.35, r * 1.2, r * 1.55, 0, 0, TAU);
      c.fill();
      c.stroke();
    } else if (hs === 'bob') {
      c.fillStyle = hc;
      c.strokeStyle = ol;
      c.lineWidth = lw;
      c.beginPath();
      c.ellipse(x, y + r * 0.08, r * 1.22, r * 1.15, 0, 0, TAU);
      c.fill();
      c.stroke();
    } else if (hs === 'gondrong') {
      c.fillStyle = hc;
      c.strokeStyle = ol;
      c.lineWidth = lw;
      c.beginPath();
      c.ellipse(x, y + r * 0.2, r * 1.14, r * 1.3, 0, 0, TAU);
      c.fill();
      c.stroke();
    } else if (hs === 'ikal' && tr.gender === 'P') {
      c.fillStyle = hc;
      c.beginPath();
      for (var ci = 0; ci < 9; ci++) {
        var ca = ci / 9 * TAU;
        c.moveTo(x + Math.cos(ca) * r * 1.05 + r * 0.42, y + r * 0.2 + Math.sin(ca) * r * 1.1);
        c.arc(x + Math.cos(ca) * r * 1.05, y + r * 0.2 + Math.sin(ca) * r * 1.1, r * 0.42, 0, TAU);
      }
      c.fill();
    } else if (hs === 'kuncir') {
      c.fillStyle = hc;
      c.strokeStyle = ol;
      c.lineWidth = lw * 0.8;
      c.beginPath();
      c.ellipse(x + r * 0.95, y - r * 0.15, r * 0.38, r * 0.78, 0.45, 0, TAU);
      c.fill();
      c.stroke();
    }
  }
  if (o.layer === 'back') { c.restore(); return; }

  var hw = r * (headShape === 'round' ? 1.06 : headShape === 'square' ? 1.02 : headShape === 'long' ? 0.88 : 0.96);
  var hh = r * (headShape === 'long' ? 1.16 : headShape === 'round' ? 0.98 : 1.06);

  if (!hij) {
    c.fillStyle = tr.skin;
    c.strokeStyle = ol;
    c.lineWidth = lw * 0.85;
    for (var exs = -1; exs <= 1; exs += 2) {
      c.beginPath();
      c.ellipse(x + exs * hw * 0.98, y + r * 0.05, r * 0.2, r * 0.28, 0, 0, TAU);
      c.fill();
      c.stroke();
    }
  }

  c.fillStyle = tr.skin;
  c.beginPath();
  if (headShape === 'square') {
    c.moveTo(x - hw * 0.92, y - hh * 0.6);
    c.quadraticCurveTo(x, y - hh * 1.06, x + hw * 0.92, y - hh * 0.6);
    c.lineTo(x + hw * 0.95, y + hh * 0.65);
    c.quadraticCurveTo(x, y + hh * 1.08, x - hw * 0.95, y + hh * 0.65);
    c.closePath();
  } else {
    c.ellipse(x, y, hw, hh, 0, 0, TAU);
  }
  c.fill();

  /* One crisp shade tone on the right side of the face */
  c.save();
  c.clip();
  c.fillStyle = mix(tr.skin, PAL.ink, 0.16);
  c.fillRect(x + hw * 0.35, y - hh * 1.2, hw, hh * 2.4);
  c.restore();

  c.strokeStyle = ol;
  c.lineWidth = small ? Math.max(1, lw * 0.8) : lw;
  c.stroke();

  if (hij) {
    c.fillStyle = hijabCol(tr);
    c.strokeStyle = ol;
    c.lineWidth = lw * 0.85;
    c.beginPath();
    c.ellipse(x, y - hh * 0.38, hw * 1.12, hh * 0.78, 0, Math.PI, TAU);
    c.quadraticCurveTo(x, y - hh * 0.62, x - hw * 1.12, y - hh * 0.38);
    c.fill();
    c.stroke();
    c.beginPath();
    c.moveTo(x - hw * 1.12, y - hh * 0.38);
    c.quadraticCurveTo(x - hw * 1.18, y + hh * 0.4, x - hw * 0.9, y + hh * 0.85);
    c.lineTo(x - hw * 0.84, y + hh * 0.2);
    c.quadraticCurveTo(x - hw * 0.95, y - hh * 0.2, x - hw * 0.8, y - hh * 0.45);
    c.fill();
    c.beginPath();
    c.moveTo(x + hw * 1.12, y - hh * 0.38);
    c.quadraticCurveTo(x + hw * 1.18, y + hh * 0.4, x + hw * 0.9, y + hh * 0.85);
    c.lineTo(x + hw * 0.84, y + hh * 0.2);
    c.quadraticCurveTo(x + hw * 0.95, y - hh * 0.2, x + hw * 0.8, y - hh * 0.45);
    c.fill();
    c.beginPath();
    c.moveTo(x - hw * 1.08, y + hh * 0.75);
    c.quadraticCurveTo(x, y + hh * 1.5, x + hw * 1.08, y + hh * 0.75);
    c.lineTo(x + hw * 0.7, y + hh * 0.96);
    c.quadraticCurveTo(x, y + hh * 1.2, x - hw * 0.7, y + hh * 0.96);
    c.fill();
  } else if (f.hair !== 'botak') {
    c.fillStyle = hc;
    c.strokeStyle = ol;
    c.lineWidth = lw * 0.8;
    c.beginPath();
    if (hs === 'jabrik') {
      c.moveTo(x - hw * 1.02, y - hh * 0.15);
      for (var ji = 0; ji <= 6; ji++) {
        var ja = Math.PI + ji / 6 * Math.PI;
        c.lineTo(x + Math.cos(ja) * hw * (ji % 2 ? 1.26 : 1.02), y - hh * 0.2 + Math.sin(ja) * hh * (ji % 2 ? 1.24 : 0.95));
      }
      c.closePath();
    } else if (hs === 'belah') {
      c.ellipse(x, y - hh * 0.26, hw * 1.05, hh * 0.85, 0, Math.PI, TAU);
      c.lineTo(x + hw * 0.2, y - hh * 0.5);
      c.quadraticCurveTo(x - hw * 0.3, y - hh * 0.25, x - hw * 1.05, y - hh * 0.2);
    } else if (hs === 'ikal') {
      for (var ii = 0; ii < 7; ii++) {
        var ia = Math.PI + ii / 6 * Math.PI;
        c.moveTo(x + Math.cos(ia) * hw * 0.9, y - hh * 0.25 + Math.sin(ia) * hh * 0.8);
        c.arc(x + Math.cos(ia) * hw * 0.9, y - hh * 0.25 + Math.sin(ia) * hh * 0.8, r * 0.34, 0, TAU);
      }
    } else {
      c.ellipse(x, y - hh * 0.3, hw * 1.05, hh * 0.78, 0, Math.PI, TAU);
      if (hs === 'panjang' || hs === 'bob' || hs === 'kuncir' || hs === 'gondrong') {
        c.lineTo(x + hw * 1.05, y + hh * 0.1);
        c.lineTo(x + hw * 0.8, y - hh * 0.3);
        c.lineTo(x - hw * 0.8, y - hh * 0.3);
        c.lineTo(x - hw * 1.05, y + hh * 0.1);
      }
    }
    c.fill();
    c.stroke();
    if (hs === 'panjang' || hs === 'gondrong') {
      c.beginPath();
      for (var sx = -1; sx <= 1; sx += 2) {
        c.ellipse(x + sx * hw * 0.98, y + hh * (hs === 'panjang' ? 0.75 : 0.45), r * 0.3, hh * (hs === 'panjang' ? 0.95 : 0.6), sx * 0.12, 0, TAU);
      }
      c.fill();
    }
  }

  /* Accessories: peci, cap, ojol helmet */
  if ((acc === 'peci' || o.peci) && !hij) {
    c.fillStyle = PAL.ink;
    c.strokeStyle = ol;
    c.lineWidth = lw * 0.85;
    c.beginPath();
    c.moveTo(x - hw * 0.92, y - hh * 0.5);
    c.lineTo(x - hw * 0.82, y - hh * 1.15);
    c.quadraticCurveTo(x, y - hh * 1.24, x + hw * 0.82, y - hh * 1.15);
    c.lineTo(x + hw * 0.92, y - hh * 0.5);
    c.closePath();
    c.fill();
    c.stroke();
    c.strokeStyle = PAL.amber;
    c.lineWidth = Math.max(1, r * 0.08);
    c.beginPath();
    c.moveTo(x - hw * 0.86, y - hh * 0.56);
    c.lineTo(x + hw * 0.86, y - hh * 0.56);
    c.stroke();
  } else if (acc === 'ojol_helmet' && !hij && !o.noHelmet) {
    c.fillStyle = PAL.green;
    c.strokeStyle = ol;
    c.lineWidth = lw;
    c.beginPath();
    c.arc(x, y - hh * 0.18, hw * 1.18, Math.PI * 0.92, TAU * 1.04);
    c.lineTo(x + hw * 1.08, y + hh * 0.25);
    c.lineTo(x + hw * 0.86, y - hh * 0.28);
    c.quadraticCurveTo(x, y - hh * 0.52, x - hw * 0.86, y - hh * 0.28);
    c.lineTo(x - hw * 1.08, y + hh * 0.25);
    c.closePath();
    c.fill();
    c.stroke();
    c.fillStyle = PAL.cream;
    c.fillRect(x - hw * 0.25, y - hh * 1.25, hw * 0.5, hh * 0.58);
    c.fillStyle = 'rgba(20,28,40,0.45)';
    c.fillRect(x - hw * 0.9, y - hh * 0.45, hw * 1.8, hh * 0.32);
  } else if ((acc === 'cap' || o.hat) && !hij) {
    c.fillStyle = PAL.red;
    c.strokeStyle = ol;
    c.lineWidth = lw * 0.8;
    c.beginPath();
    c.ellipse(x, y - hh * 0.55, hw * 1.08, hh * 0.52, 0, Math.PI, TAU);
    c.fill();
    c.stroke();
    c.fillStyle = mix(PAL.red, PAL.ink, 0.25);
    c.fillRect(x - hw * 0.85, y - hh * 0.62, hw * 1.9, r * 0.2);
  }

  var ex = side * r * 0.18, eo = r * 0.39, ey = y - r * 0.04;
  c.strokeStyle = f.band === 'tua' ? mix(tr.hair, GREY, 0.6) : tr.hair;
  c.lineWidth = Math.max(0.9, r * 0.09 * (f.brow || 2) / 2);
  c.beginPath();
  c.moveTo(x + ex - eo - r * 0.2, ey - r * 0.32);
  c.lineTo(x + ex - eo + r * 0.18, ey - r * 0.36);
  c.moveTo(x + ex + eo - r * 0.18, ey - r * 0.36);
  c.lineTo(x + ex + eo + r * 0.2, ey - r * 0.32);
  c.stroke();

  var ew = r * (f.eye === 'lebar' ? 0.22 : f.eye === 'sipit' ? 0.2 : 0.17);
  var eh = r * (f.eye === 'sipit' ? 0.08 : f.eye === 'lebar' ? 0.16 : 0.13);
  var blink = !!o.blink;

  for (var sx2 = -1; sx2 <= 1; sx2 += 2) {
    var cx = x + ex + sx2 * eo;
    if (blink && !o.redEyes) {
      c.strokeStyle = ol;
      c.lineWidth = Math.max(1.2, r * 0.09);
      c.beginPath();
      c.moveTo(cx - ew, ey);
      c.lineTo(cx + ew, ey);
      c.stroke();
      continue;
    }
    if (!small) {
      c.fillStyle = o.redEyes ? '#3a0808' : '#ffffff';
      c.beginPath();
      c.ellipse(cx, ey, ew, Math.max(eh, 1), 0, 0, TAU);
      c.fill();
      c.strokeStyle = ol;
      c.lineWidth = Math.max(0.7, r * 0.05);
      c.stroke();
    }
    c.fillStyle = o.redEyes ? PAL.brightRed : PAL.ink;
    c.beginPath();
    c.arc(cx + side * ew * 0.25, ey, Math.max(small ? 1 : 1.3, Math.min(eh, ew) * (o.redEyes ? 1.25 : 0.9)), 0, TAU);
    c.fill();
    if (o.redEyes) {
      c.fillStyle = 'rgba(255,48,48,0.38)';
      c.beginPath();
      c.arc(cx, ey, ew * 2.1, 0, TAU);
      c.fill();
    }
  }

  if (!small) {
    c.strokeStyle = mix(tr.skin, PAL.ink, 0.48);
    c.lineWidth = Math.max(1, r * 0.07);
    var nw = f.nose === 'lebar' ? 0.2 : f.nose === 'mancung' ? 0.1 : 0.13;
    var nl = f.nose === 'mancung' ? 0.42 : 0.3;
    c.beginPath();
    c.moveTo(x + ex, y + r * 0.02);
    c.lineTo(x + ex + r * 0.04, y + r * nl);
    c.moveTo(x + ex - r * nw, y + r * (nl + 0.04));
    c.quadraticCurveTo(x + ex, y + r * (nl + 0.1), x + ex + r * nw, y + r * (nl + 0.04));
    c.stroke();

    var my = y + r * 0.62, mw = r * (f.mouth === 'tebal' ? 0.3 : 0.26);
    c.strokeStyle = '#7a2a28';
    c.lineWidth = Math.max(1.1, r * (f.mouth === 'tebal' ? 0.12 : 0.08));
    c.beginPath();
    c.moveTo(x + ex - mw, my);
    if (f.mouth === 'senyum') c.quadraticCurveTo(x + ex, my + r * 0.16, x + ex + mw, my);
    else c.lineTo(x + ex + mw, my + (f.mouth === 'tebal' ? r * 0.02 : 0));
    c.stroke();

    if (f.blush) {
      c.fillStyle = 'rgba(230,90,90,0.22)';
      c.beginPath();
      c.arc(x - r * 0.54 + ex, y + r * 0.32, r * 0.16, 0, TAU);
      c.arc(x + r * 0.54 + ex, y + r * 0.32, r * 0.16, 0, TAU);
      c.fill();
    }
  } else {
    c.strokeStyle = '#7a2a28';
    c.lineWidth = 1;
    c.beginPath();
    c.moveTo(x + ex - r * 0.22, y + r * 0.56);
    c.lineTo(x + ex + r * 0.22, y + r * 0.56);
    c.stroke();
  }

  if (f.stache) {
    c.fillStyle = hc;
    c.beginPath();
    c.ellipse(x + ex - r * 0.15, y + r * 0.48, r * 0.2, r * 0.08, 0.2, 0, TAU);
    c.ellipse(x + ex + r * 0.15, y + r * 0.48, r * 0.2, r * 0.08, -0.2, 0, TAU);
    c.fill();
  }

  if (f.mask === 'on') {
    var mkw = hw * 0.92, mt = y + r * 0.14, mb = y + r * 0.88;
    c.strokeStyle = '#e8eef0';
    c.lineWidth = Math.max(0.8, r * 0.06);
    c.beginPath();
    c.moveTo(x - mkw, mt + r * 0.1); c.lineTo(x - hw, y);
    c.moveTo(x + mkw, mt + r * 0.1); c.lineTo(x + hw, y);
    c.stroke();
    c.fillStyle = '#a9d6e5';
    c.strokeStyle = ol;
    c.lineWidth = lw * 0.7;
    c.beginPath();
    c.moveTo(x - mkw, mt);
    c.quadraticCurveTo(x + ex, mt - r * 0.12, x + mkw, mt);
    c.lineTo(x + mkw * 0.82, mb - r * 0.1);
    c.quadraticCurveTo(x + ex, mb + r * 0.1, x - mkw * 0.82, mb - r * 0.1);
    c.closePath();
    c.fill();
    c.stroke();
  }

  if (gl !== 'none') {
    var glw = ew * 1.55, glh = gl === 'bulat' ? glw : ew * (gl === 'hitam' ? 1.2 : 1.1);
    c.strokeStyle = ol;
    c.lineWidth = Math.max(1, r * (gl === 'kotak' ? 0.09 : 0.07));
    c.beginPath();
    for (var gx = -1; gx <= 1; gx += 2) {
      var gcx = x + ex + gx * eo;
      if (gl === 'bulat') { c.moveTo(gcx + glw, ey); c.arc(gcx, ey, glw, 0, TAU); }
      else c.rect(gcx - glw, ey - glh, glw * 2, glh * 2);
    }
    c.moveTo(x + ex - eo + glw, ey);
    c.lineTo(x + ex + eo - glw, ey);
    if (gl === 'hitam') { c.fillStyle = 'rgba(18,16,26,0.92)'; c.fill(); }
    c.stroke();
    if (gl === 'hitam' && o.redEyes) {
      for (var rx = -1; rx <= 1; rx += 2) {
        c.fillStyle = PAL.brightRed;
        c.beginPath();
        c.arc(x + ex + rx * eo, ey, Math.max(1.4, ew * 0.58), 0, TAU);
        c.fill();
      }
    }
  }
  c.restore();
}

/* Full body drawn at ctx origin = feet. Thick dark outline + flat fill + one shade tone */
function fig(c, sc, o, t, side, back) {
  if (o.lk === 'tuyul') sc *= 0.68;
  var f = o.face || {}, gk = o.lk === 'besar' ? 1.24 : 1;
  var h = 58 * sc * (f.tall || 1) * gk;
  var bw = 9.5 * sc * (f.wide || 1) * gk;
  var ol = PAL.ink, olw = Math.max(1.4, 1.8 * sc);
  var top = f.top || 'kemeja';
  var bot = f.bottom || (o.gender === 'P' ? 'rok' : 'jeans');
  var foot = f.foot || 'sneaker';
  var sw = 0, lift = o.float ? -6 * sc : -1;

  var shirt = top === 'polisi' && !o.wrong ? POLISI : (top === 'ojol' && !o.wrong ? PAL.green : o.shirt);
  var shadeShirt = mix(shirt, PAL.ink, 0.32);
  var pants = o.pants || (bot === 'jeans' ? JEANS : pantsOf(o.shirt, o.gender === 'P'));
  var ft = { skin: o.skin, hair: o.hair, shirt: o.shirt, gender: o.gender, face: f, wrong: o.wrong };
  var fo = { redEyes: o.redEyes, side: side || 0, back: !!back, hat: o.hat, blink: o.blink, noHelmet: o.noHelmet, layer: 'back' };

  if (!back) drawFace(c, (side || 0) * 1.2 * sc, -h * 0.92, 7.6 * sc, ft, fo);

  c.save();
  c.lineJoin = 'round';
  c.lineCap = 'round';
  var hip = -h * 0.38;
  var L = [[-4.2 * sc, -4.5 * sc, lift], [4.2 * sc, 4.5 * sc, lift]];

  var seg = function (k0, k1, col, w) {
    c.beginPath();
    for (var li = 0; li < L.length; li++) {
      c.moveTo(lerp(L[li][0], L[li][1], k0), lerp(hip, L[li][2], k0));
      c.lineTo(lerp(L[li][0], L[li][1], k1), lerp(hip, L[li][2], k1));
    }
    c.strokeStyle = ol; c.lineWidth = w + olw * 1.5; c.stroke();
    c.strokeStyle = col; c.lineWidth = w; c.stroke();
  };

  seg(0, 1, bot === 'pendek' ? o.skin : pants, 5.2 * sc);
  if (bot === 'pendek') {
    c.lineCap = 'butt';
    seg(0, 0.64, pants, 5.8 * sc);
    c.lineCap = 'round';
  }
  if (bot === 'olahraga') {
    c.strokeStyle = 'rgba(255,255,255,0.8)';
    c.lineWidth = 0.9 * sc;
    c.beginPath();
    for (var oi = 0; oi < L.length; oi++) {
      var d = L[oi][0] < 0 ? -2 * sc : 2 * sc;
      c.moveTo(L[oi][0] + d, hip);
      c.lineTo(L[oi][1] + d, L[oi][2] - 1.5 * sc);
    }
    c.stroke();
  }

  for (var fi = 0; fi < L.length; fi++) {
    var fx = L[fi][1], fy = L[fi][2], x0 = fx + (side || 0) * 1.5 * sc;
    c.strokeStyle = ol;
    c.lineWidth = olw * 0.9;
    if (foot === 'boots') {
      c.fillStyle = '#3a2416';
      c.beginPath();
      c.rect(x0 - 2.9 * sc, fy - 8 * sc, 5.8 * sc, 8 * sc);
      c.ellipse(x0, fy, 3.6 * sc, 2 * sc, 0, 0, TAU);
      c.fill(); c.stroke();
    } else if (foot === 'sandal') {
      c.fillStyle = '#2a7ac0';
      c.beginPath(); c.ellipse(x0, fy + 0.5 * sc, 3.5 * sc, 1.3 * sc, 0, 0, TAU); c.fill(); c.stroke();
      c.fillStyle = o.skin;
      c.beginPath(); c.ellipse(x0, fy - 0.3 * sc, 2.5 * sc, 1.2 * sc, 0, 0, TAU); c.fill();
    } else {
      c.fillStyle = PAL.cream;
      c.beginPath(); c.ellipse(x0, fy, 3.6 * sc, 2 * sc, 0, 0, TAU); c.fill(); c.stroke();
      c.fillStyle = PAL.red;
      c.fillRect(x0 - 2 * sc, fy - 0.7 * sc, 4 * sc, 0.9 * sc);
    }
  }

  var sh = -h * 0.82, wa = -h * 0.42;
  var torsoPath = function (y0, y1, w0, w1) {
    c.beginPath();
    c.moveTo(-w1, y1);
    c.quadraticCurveTo(-w0 * 1.12, (y0 + y1) / 2, -w0 * 0.82, y0);
    c.lineTo(w0 * 0.82, y0);
    c.quadraticCurveTo(w0 * 1.12, (y0 + y1) / 2, w1, y1);
    c.closePath();
  };

  if (bot === 'rok') {
    c.fillStyle = SKIRT[f.skirt || 0];
    c.beginPath();
    c.moveTo(-bw * 0.95, wa);
    c.lineTo(bw * 0.95, wa);
    c.lineTo(bw * 1.5, -h * 0.17);
    c.quadraticCurveTo(0, -h * 0.13, -bw * 1.5, -h * 0.17);
    c.closePath();
    c.fill();
    c.strokeStyle = ol; c.lineWidth = olw; c.stroke();
  } else {
    c.fillStyle = pants;
    torsoPath(wa - h * 0.04, hip + h * 0.02, bw * 0.98, bw * 1.02);
    c.fill();
    c.strokeStyle = ol; c.lineWidth = olw; c.stroke();
  }

  /* Arms */
  var A = [[-bw * 0.9, -bw * 1.25, -h * 0.46], [bw * 0.9, bw * 1.25, -h * 0.48]];
  var drawArm = function (k, col, w) {
    c.beginPath();
    for (var ai = 0; ai < A.length; ai++) {
      c.moveTo(A[ai][0], -h * 0.78);
      c.lineTo(lerp(A[ai][0], A[ai][1], k), lerp(-h * 0.78, A[ai][2], k));
    }
    c.strokeStyle = ol; c.lineWidth = w + olw * 1.4; c.stroke();
    c.strokeStyle = col; c.lineWidth = w; c.stroke();
  };
  drawArm(1, o.skin, 4.2 * sc);

  /* Torso flat fill + 1 shade tone */
  c.fillStyle = shirt;
  torsoPath(sh, wa - h * 0.02, bw * 1.0, bw * 1.04);
  c.fill();
  c.save();
  c.clip();
  c.fillStyle = shadeShirt;
  c.fillRect(bw * 0.25, sh, bw * 1.2, wa - sh);
  c.restore();
  c.strokeStyle = ol;
  c.lineWidth = olw;
  c.stroke();
  drawArm(0.42, shirt, 5.2 * sc);

  if (top === 'olahraga') {
    c.fillStyle = 'rgba(255,255,255,0.85)';
    c.fillRect(-bw * 0.98, -h * 0.75, bw * 0.22, h * 0.3);
    c.fillRect(bw * 0.76, -h * 0.75, bw * 0.22, h * 0.3);
  } else if (top === 'ojol') {
    c.fillStyle = PAL.ink;
    c.fillRect(-bw * 0.95, -h * 0.76, bw * 1.9, h * 0.08);
    c.fillStyle = PAL.amber;
    c.fillRect(-bw * 0.85, -h * 0.56, bw * 1.7, h * 0.045);
  } else if (top === 'polisi') {
    c.fillStyle = '#3a2a18';
    c.fillRect(-bw * 1.0, sh, bw * 0.45, 1.4 * sc);
    c.fillRect(bw * 0.55, sh, bw * 0.45, 1.4 * sc);
    c.fillStyle = PAL.ink;
    c.fillRect(-bw * 1.02, wa - h * 0.05, bw * 2.04, 1.6 * sc);
    c.fillStyle = PAL.amber;
    c.beginPath(); c.arc(-bw * 0.48, -h * 0.64, 1.1 * sc, 0, TAU); c.fill();
  } else if (!back) {
    c.fillStyle = mix(shirt, '#ffffff', 0.4);
    c.beginPath();
    c.moveTo(-bw * 0.55, sh); c.lineTo(0, -h * 0.74); c.lineTo(-bw * 0.1, sh - 1);
    c.moveTo(bw * 0.55, sh); c.lineTo(0, -h * 0.74); c.lineTo(bw * 0.1, sh - 1);
    c.fill();
  }

  if (o.basket) {
    var bx = bw * 1.05;
    c.fillStyle = PAL.red;
    c.fillRect(bx, -h * 0.58, 10 * sc, 7 * sc);
    c.strokeStyle = ol;
    c.lineWidth = olw * 0.8;
    c.strokeRect(bx, -h * 0.58, 10 * sc, 7 * sc);
    if (o.items) {
      for (var bi = 0; bi < o.items; bi++) {
        c.fillStyle = [PAL.amber, PAL.ice, PAL.green][bi % 3];
        c.fillRect(bx + 1.2 * sc + bi * 2.8 * sc, -h * 0.58 - 3.2 * sc, 2.4 * sc, 3.6 * sc);
      }
    }
  }

  if (o.lk === 'pocong') {
    c.fillStyle = '#ece6d6';
    c.strokeStyle = ol;
    c.lineWidth = olw;
    torsoPath(sh, -h * 0.04, bw * 1.1, bw * 0.78);
    c.fill();
    c.stroke();
    c.strokeStyle = '#9e927c';
    c.lineWidth = 1.4 * sc;
    c.beginPath();
    c.moveTo(-bw, -h * 0.66); c.lineTo(bw, -h * 0.64);
    c.moveTo(-bw * 0.85, -h * 0.22); c.lineTo(bw * 0.85, -h * 0.2);
    c.stroke();
  }

  if (o.wet) {
    c.fillStyle = 'rgba(120,190,255,0.85)';
    for (var wi = 0; wi < 2; wi++) {
      var q = ((t || 0) * 1.4 + wi * 0.5) % 1;
      c.beginPath();
      c.arc(bw * 1.3 + wi * 2 * sc, -h * 0.52 + q * h * 0.45, 1.3 * sc, 0, TAU);
      c.fill();
    }
  }

  c.fillStyle = o.skin;
  c.strokeStyle = ol;
  c.lineWidth = olw * 0.7;
  c.fillRect(-1.8 * sc, -h * 0.87, 3.6 * sc, h * 0.06);

  var hr = 7.6 * sc, hx0 = (side || 0) * 1.2 * sc, hy0 = -h * 0.92;
  fo.layer = back ? '' : 'front';
  drawFace(c, hx0, hy0, hr, ft, fo);

  if (o.lk === 'pocong') {
    c.fillStyle = '#ece6d6';
    c.strokeStyle = ol;
    c.lineWidth = olw * 0.85;
    c.beginPath();
    c.ellipse(hx0, hy0 - hr * 1.06, hr * 0.34, hr * 0.44, 0, 0, TAU);
    c.fill();
    c.stroke();
  }
  if (o.lk === 'kunti' && !back) {
    c.fillStyle = o.hair || PAL.ink;
    c.beginPath();
    c.ellipse(hx0, hy0 - hr * 0.08, hr * 1.05, hr * 0.9, 0, Math.PI * 0.95, TAU * 1.02);
    c.fill();
    c.strokeStyle = o.hair || PAL.ink;
    c.lineWidth = 1.8 * sc;
    c.beginPath();
    for (var ki = -3; ki <= 3; ki++) {
      c.moveTo(hx0 + ki * hr * 0.26, hy0 - hr * 0.2);
      c.lineTo(hx0 + ki * hr * 0.3, hy0 + hr * (0.55 + (ki & 1) * 0.32));
    }
    c.stroke();
  }
  c.restore();
}

function drawKtpFace(cv, traits) {
  if (!cv) return;
  var c = cv.getContext('2d'), w = cv.width, h = cv.height;
  var bg = c.createLinearGradient(0, 0, 0, h);
  bg.addColorStop(0, PAL.red);
  bg.addColorStop(1, mix(PAL.red, PAL.ink, 0.3));
  c.fillStyle = traits.gender === 'P' ? '#2f6fb8' : bg;
  c.fillRect(0, 0, w, h);
  var sc = w * 0.26 / 7.6;
  var fh = 58 * sc * ((traits.face && traits.face.tall) || 1);
  c.save();
  c.translate(w / 2, h * 0.46 + fh * 0.92);
  fig(c, sc, {
    skin: traits.skin, hair: traits.hair, shirt: traits.shirt,
    gender: traits.gender, face: traits.face, wrong: traits.wrong, noHelmet: true
  }, 0, 0, false);
  c.restore();
  if (traits.glitch) {
    for (var i = 0; i < 5; i++) {
      c.fillStyle = i & 1 ? 'rgba(0,255,230,0.55)' : 'rgba(255,0,170,0.5)';
      var gy = h * (0.12 + i * 0.19 + hash(i * 19) * 0.05);
      c.fillRect(0, gy, w, 2 + (i % 3));
      c.drawImage(cv, 0, gy, w, 6, (i % 2 ? 4 : -4), gy, w, 6);
    }
  }
  c.strokeStyle = PAL.ink;
  c.lineWidth = 2;
  c.strokeRect(1, 1, w - 2, h - 2);
}

function drawMemoPortrait(cv) {
  if (!cv) return;
  var c = cv.getContext('2d'), w = cv.width, h = cv.height;
  c.fillStyle = PAL.cream;
  c.fillRect(0, 0, w, h);
  c.fillStyle = mix(PAL.amber, PAL.cream, 0.72);
  c.beginPath();
  c.arc(w / 2, h / 2, w * 0.45, 0, TAU);
  c.fill();
  var darto = root.AM && root.AM.SIGNATURES ? root.AM.SIGNATURES.pak_darto : null;
  if (darto) {
    var sc = w * 0.25 / 7.6;
    var fh = 58 * sc;
    c.save();
    c.translate(w / 2, h * 0.5 + fh * 0.9);
    fig(c, sc, {
      skin: darto.skin, hair: darto.hair, shirt: darto.shirt,
      gender: 'L', face: darto.face, peci: true
    }, 0, 0, false);
    c.restore();
  }
  c.strokeStyle = PAL.wood;
  c.lineWidth = 2;
  c.strokeRect(1, 1, w - 2, h - 2);
}

/* ---------- 2D Counter Scene Renderer ---------- */
var hits = [];

function pushHit(key, label, x, y, w, h) {
  hits.push({ key: key, label: label, x: x, y: y, w: w, h: h });
}

function drawMarkBox(c, x, y, w, h, t) {
  var pulse = 0.75 + 0.25 * Math.sin(t * 5);
  c.save();
  c.strokeStyle = 'rgba(232,184,74,' + pulse + ')';
  c.lineWidth = 3;
  c.setLineDash([7, 4]);
  c.strokeRect(x, y, w, h);
  c.setLineDash([]);
  c.fillStyle = PAL.amber;
  c.beginPath();
  c.arc(x + w - 4, y + 4, 10, 0, TAU);
  c.fill();
  c.fillStyle = PAL.ink;
  c.font = '900 12px system-ui';
  c.textAlign = 'center';
  c.textBaseline = 'middle';
  c.fillText('!', x + w - 4, y + 4.5);
  c.restore();
}

function drawShelfBg(c, x, y, w, h) {
  c.save();
  c.fillStyle = mix(PAL.wall, PAL.ink, 0.28);
  c.strokeStyle = PAL.ink;
  c.lineWidth = 2;
  c.fillRect(x, y, w, h);
  c.strokeRect(x, y, w, h);
  c.fillStyle = mix(PAL.red, PAL.ink, 0.3);
  c.fillRect(x, y, w, h * 0.1);
  for (var r = 1; r <= 3; r++) {
    var sy = y + h * (0.28 * r);
    c.fillStyle = mix(PAL.wood, PAL.ink, 0.45);
    c.fillRect(x + 4, sy, w - 8, 4);
    for (var i = 0; i < 5; i++) {
      var bx = x + 10 + i * ((w - 20) / 5);
      var bh = 10 + (i % 3) * 4;
      c.fillStyle = [PAL.amber, PAL.red, PAL.green, PAL.ice, PAL.cream][(r + i) % 5];
      c.globalAlpha = 0.45;
      c.fillRect(bx, sy - bh, (w - 30) / 6, bh);
      c.globalAlpha = 1;
    }
  }
  c.restore();
}

function drawWallClock(c, cx, cy, r, G, clockBack, t) {
  c.save();
  c.fillStyle = clockBack ? '#3a141c' : PAL.cream;
  c.strokeStyle = PAL.ink;
  c.lineWidth = 3;
  c.beginPath(); c.arc(cx, cy, r, 0, TAU); c.fill(); c.stroke();
  c.strokeStyle = clockBack ? PAL.brightRed : PAL.ink;
  c.lineWidth = 1.5;
  for (var i = 0; i < 12; i++) {
    var a = i / 12 * TAU - Math.PI / 2;
    c.beginPath();
    c.moveTo(cx + Math.cos(a) * r * 0.78, cy + Math.sin(a) * r * 0.78);
    c.lineTo(cx + Math.cos(a) * r * 0.9, cy + Math.sin(a) * r * 0.9);
    c.stroke();
  }
  var sec = G ? G.clock : 22 * 3600;
  var hrA = ((sec / 3600) % 12) / 12 * TAU - Math.PI / 2;
  var mnA = ((sec / 60) % 60) / 60 * TAU - Math.PI / 2;
  var scA = (clockBack ? -t * 1.9 : t * 1.0) % TAU - Math.PI / 2;
  c.strokeStyle = clockBack ? PAL.brightRed : PAL.ink;
  c.lineWidth = 2.6;
  c.beginPath(); c.moveTo(cx, cy); c.lineTo(cx + Math.cos(hrA) * r * 0.5, cy + Math.sin(hrA) * r * 0.5); c.stroke();
  c.lineWidth = 1.8;
  c.beginPath(); c.moveTo(cx, cy); c.lineTo(cx + Math.cos(mnA) * r * 0.72, cy + Math.sin(mnA) * r * 0.72); c.stroke();
  c.strokeStyle = clockBack ? '#ff6060' : PAL.red;
  c.lineWidth = 1.4;
  c.beginPath(); c.moveTo(cx, cy); c.lineTo(cx + Math.cos(scA) * r * 0.8, cy + Math.sin(scA) * r * 0.8); c.stroke();
  c.fillStyle = PAL.ink;
  c.beginPath(); c.arc(cx, cy, 2.4, 0, TAU); c.fill();
  c.restore();
}

function drawThermometer(c, x, y, w, h, temp, t) {
  var cold = temp != null && temp <= 12;
  c.save();
  c.fillStyle = cold ? '#16283a' : PAL.night1;
  c.strokeStyle = cold ? PAL.ice : PAL.ink;
  c.lineWidth = 2.5;
  c.beginPath();
  c.roundRect ? c.roundRect(x, y, w, h, 8) : c.rect(x, y, w, h);
  c.fill(); c.stroke();
  /* tube */
  var tx = x + w * 0.28, ty = y + 8, th = h - 22;
  c.fillStyle = '#242030';
  c.fillRect(tx - 3, ty, 6, th);
  var fillRatio = temp == null ? 0.5 : clamp((temp - 0) / 36, 0.1, 0.95);
  c.fillStyle = cold ? PAL.ice : PAL.amber;
  c.fillRect(tx - 2, ty + th * (1 - fillRatio), 4, th * fillRatio);
  c.beginPath(); c.arc(tx, ty + th + 3, 5, 0, TAU); c.fill();
  /* digital readout */
  c.fillStyle = cold ? '#b8f2ff' : PAL.amber;
  c.font = '900 ' + Math.round(Math.max(10, w * 0.25)) + 'px system-ui';
  c.textAlign = 'center';
  c.fillText((temp != null ? temp : 27) + '°C', x + w * 0.66, y + h * 0.56);
  if (cold) {
    c.fillStyle = 'rgba(152,222,242,' + (0.35 + 0.2 * Math.sin(t * 4)) + ')';
    c.beginPath(); c.arc(x + w * 0.8, y + 10, 3, 0, TAU); c.fill();
    c.beginPath(); c.arc(x + w * 0.65, y + h - 9, 2.5, 0, TAU); c.fill();
  }
  c.restore();
}

function drawGlassFridge(c, x, y, w, h, cust, sc, t) {
  c.save();
  c.fillStyle = PAL.fridge;
  c.strokeStyle = PAL.ink;
  c.lineWidth = 3;
  c.fillRect(x, y, w, h);
  c.strokeRect(x, y, w, h);
  /* glowing header */
  c.fillStyle = PAL.ice;
  c.fillRect(x + 3, y + 3, w - 6, h * 0.09);
  c.fillStyle = PAL.ink;
  c.font = '900 ' + Math.max(7, Math.round(w * 0.11)) + 'px system-ui';
  c.textAlign = 'center';
  c.fillText('DINGIN', x + w * 0.5, y + h * 0.075);

  /* glass window interior */
  var gx = x + 6, gy = y + h * 0.12, gw = w - 12, gh = h * 0.82;
  c.fillStyle = '#152432';
  c.fillRect(gx, gy, gw, gh);
  c.strokeStyle = mix(PAL.ice, PAL.ink, 0.35);
  c.lineWidth = 2;
  c.strokeRect(gx, gy, gw, gh);

  for (var r = 1; r <= 3; r++) {
    var sy = gy + gh * (0.24 * r);
    c.fillStyle = '#2e475c';
    c.fillRect(gx + 2, sy, gw - 4, 3);
    for (var b = 0; b < 4; b++) {
      c.fillStyle = [PAL.ice, PAL.green, PAL.amber, PAL.red][(r + b) % 4];
      c.fillRect(gx + 6 + b * ((gw - 12) / 4), sy - 11, (gw - 22) / 4, 11);
    }
  }

  /* mirrored dim reflection of customer (unless noReflect!) */
  if (cust && !cust.noReflect) {
    c.save();
    c.beginPath();
    c.rect(gx, gy, gw, gh);
    c.clip();
    c.globalAlpha = 0.28;
    c.translate(gx + gw * 0.52, gy + gh * 0.94);
    c.scale(-0.72, 0.72);
    fig(c, sc, {
      skin: cust.traits.skin, hair: cust.traits.hair, shirt: cust.traits.shirt,
      gender: cust.traits.gender, face: cust.traits.face, lk: cust.lk, redEyes: cust.redEyes
    }, t, 0, false);
    c.restore();
  }

  /* glass sheen */
  c.fillStyle = 'rgba(180,235,255,0.12)';
  c.beginPath();
  c.moveTo(gx, gy); c.lineTo(gx + gw * 0.45, gy); c.lineTo(gx + gw * 0.15, gy + gh); c.lineTo(gx, gy + gh);
  c.closePath();
  c.fill();
  c.restore();
}

function scene(c, w, h, G, t) {
  hits.length = 0;
  var night = G ? G.night : 1;
  var isWonSunrise = !!(G && G.over && G.won && G.night === 5);
  var blackout = !!(G && G.phase === 'boss' && G.boss && G.boss.p === 2 && G.boss.p2State === 'active' && G.boss.p2Kind === 'lampu' && !G.uvOn);
  var shakeX = G && G.shake > 0 ? Math.sin(t * 48) * 5 * G.shake : 0;
  var shakeY = G && G.shake > 0 ? Math.cos(t * 40) * 3 * G.shake : 0;
  if (G && G.phase === 'boss' && G.boss && G.boss.bangT > 0) {
    shakeX += Math.sin(t * 70) * 6 * (G.boss.bangT / 0.4);
  }

  c.save();
  c.translate(shakeX, shakeY);

  /* 1. Back wall + ceiling gradient */
  var wallH = h * 0.76;
  var bg = c.createLinearGradient(0, 0, 0, wallH);
  if (isWonSunrise) {
    bg.addColorStop(0, '#4a3048');
    bg.addColorStop(1, '#c97a4a');
  } else {
    bg.addColorStop(0, night >= 5 ? PAL.night0 : PAL.night1);
    bg.addColorStop(1, night >= 5 ? mix(PAL.wall, PAL.ink, 0.4) : PAL.wall);
  }
  c.fillStyle = bg;
  c.fillRect(0, 0, w, wallH);

  /* wall tile bands */
  c.strokeStyle = 'rgba(20,12,20,0.28)';
  c.lineWidth = 1;
  for (var wy = 24; wy < wallH; wy += 28) {
    c.beginPath(); c.moveTo(0, wy); c.lineTo(w, wy); c.stroke();
  }

  /* 2. Floor */
  var floorG = c.createLinearGradient(0, wallH, 0, h);
  floorG.addColorStop(0, night === 1 ? '#120d19' : PAL.floorA);
  floorG.addColorStop(1, PAL.night0);
  c.fillStyle = floorG;
  c.fillRect(0, wallH, w, h - wallH);
  c.strokeStyle = PAL.ink;
  c.lineWidth = 2.5;
  c.beginPath(); c.moveTo(0, wallH); c.lineTo(w, wallH); c.stroke();

  /* 3. Fluorescent ceiling lamp + N5 flicker */
  var flicker = night === 5 && !isWonSunrise && hash(Math.floor(t * 11)) > 0.88 ? 0.35 : 1;
  c.fillStyle = isWonSunrise ? '#ffe090' : ('rgba(242,230,208,' + (0.85 * flicker) + ')');
  c.fillRect(w * 0.3, 6, w * 0.4, 7);
  if (flicker > 0.5) {
    var lampGlow = c.createRadialGradient(w * 0.5, 12, 10, w * 0.5, wallH * 0.35, w * 0.45);
    lampGlow.addColorStop(0, isWonSunrise ? 'rgba(255,210,120,0.32)' : 'rgba(242,230,208,0.12)');
    lampGlow.addColorStop(1, 'rgba(242,230,208,0)');
    c.fillStyle = lampGlow;
    c.fillRect(0, 0, w, h);
  }

  /* 4. Entrance glass door (left) */
  var doorW = Math.min(w * 0.19, 128), doorX = Math.max(10, w * 0.03);
  var doorY = h * 0.14, doorH = wallH - doorY;
  c.fillStyle = isWonSunrise ? '#f5b062' : '#0b0e18';
  c.fillRect(doorX, doorY, doorW, doorH);
  /* street lamp glow outside */
  var sg = c.createRadialGradient(doorX + doorW * 0.5, doorY + doorH * 0.25, 2, doorX + doorW * 0.5, doorY + doorH * 0.35, doorW * 0.9);
  sg.addColorStop(0, isWonSunrise ? 'rgba(255,240,180,0.7)' : 'rgba(232,184,74,0.22)');
  sg.addColorStop(1, 'rgba(0,0,0,0)');
  c.fillStyle = sg;
  c.fillRect(doorX, doorY, doorW, doorH);

  /* N5 occasional eerie silhouette outside the door */
  if (night === 5 && !isWonSunrise && (Math.sin(t * 0.65) > 0.45)) {
    c.save();
    c.globalAlpha = 0.55;
    c.fillStyle = PAL.ink;
    var sxp = doorX + doorW * 0.52;
    c.beginPath(); c.arc(sxp, doorY + doorH * 0.38, doorW * 0.14, 0, TAU); c.fill();
    c.beginPath(); c.ellipse(sxp, doorY + doorH * 0.66, doorW * 0.22, doorH * 0.24, 0, 0, TAU); c.fill();
    c.restore();
  }
  c.strokeStyle = '#707a8a';
  c.lineWidth = 3;
  c.strokeRect(doorX, doorY, doorW, doorH);
  c.strokeStyle = PAL.ink;
  c.lineWidth = 1.5;
  c.strokeRect(doorX - 1, doorY - 1, doorW + 2, doorH + 2);
  /* BUKA 24 JAM sign */
  c.fillStyle = PAL.red;
  c.strokeStyle = PAL.ink;
  c.lineWidth = 2;
  var signW = doorW * 0.84, signH = 18;
  c.fillRect(doorX + (doorW - signW) / 2, doorY + 12, signW, signH);
  c.strokeRect(doorX + (doorW - signW) / 2, doorY + 12, signW, signH);
  c.fillStyle = PAL.amber;
  c.font = '900 ' + Math.max(8, Math.round(signW * 0.14)) + 'px system-ui';
  c.textAlign = 'center';
  c.fillText('BUKA 24 JAM', doorX + doorW / 2, doorY + 25);

  /* 5. Blurred/dimmed back shelves (non-interactive atmosphere) */
  var shX = doorX + doorW + Math.max(12, w * 0.03);
  var shW = Math.min(w * 0.22, 150);
  if (w > 420) {
    drawShelfBg(c, shX, h * 0.22, shW, wallH - h * 0.22);
  }

  /* Header sign on back wall */
  var hdW = Math.min(180, w * 0.32), hdX = w * 0.5 - hdW * 0.5;
  c.fillStyle = PAL.red;
  c.strokeStyle = PAL.ink;
  c.lineWidth = 2.5;
  c.fillRect(hdX, 18, hdW, 22);
  c.strokeRect(hdX, 18, hdW, 22);
  c.fillStyle = PAL.cream;
  c.font = '900 ' + Math.max(9, Math.round(hdW * 0.075)) + 'px system-ui';
  c.textAlign = 'center';
  c.fillText('ANOMALI MINI MARKET', w * 0.5, 33);

  /* 6. N2+ Glass Fridge on right side */
  var frW = Math.min(w * 0.2, 130), frX = w - frW - Math.max(10, w * 0.03);
  var frY = h * 0.16, frH = wallH - frY;
  var curCust = G && G.phase === 'desk' ? (G.custPhase === 'at_desk' ? (G.customers[G.idx] || null) : null) : null;
  var enteringCust = G && G.phase === 'desk' && G.custPhase === 'entering' ? (G.customers[G.idx] || null) : null;
  var leavingEntry = G && G.lastLeft ? G.lastLeft : null;
  var activeDisplay = curCust || enteringCust || (leavingEntry ? leavingEntry.c : null);

  if (night >= 2) {
    drawGlassFridge(c, frX, frY, frW, frH, curCust, Math.max(1.3, h / 170), t);
    if (curCust) pushHit('scene.reflect', 'Pantulan kulkas', frX, frY, frW, frH);
  }

  /* 7. N4+ Wall Clock & Thermometer */
  if (night >= 4) {
    var clkR = clamp(h * 0.085, 16, 26);
    var clkX = w * 0.66, clkY = h * 0.23;
    var clkBack = !!(curCust && curCust.clockBack);
    drawWallClock(c, clkX, clkY, clkR, G, clkBack, t);
    if (curCust) pushHit('scene.clock', 'Jam dinding', clkX - clkR - 4, clkY - clkR - 4, clkR * 2 + 8, clkR * 2 + 8);

    var thW = 54, thH = 44;
    var thX = frX - thW - 10, thY = h * 0.22;
    if (thX > clkX + clkR + 6) {
      drawThermometer(c, thX, thY, thW, thH, curCust ? curCust.temp : 27, t);
      if (curCust) pushHit('scene.temp', 'Termometer', thX - 4, thY - 4, thW + 8, thH + 8);
    } else {
      drawThermometer(c, clkX - 27, clkY + clkR + 10, thW, thH, curCust ? curCust.temp : 27, t);
      if (curCust) pushHit('scene.temp', 'Termometer', clkX - 31, clkY + clkR + 6, thW + 8, thH + 8);
    }
  }

  /* 8. N2+ Floor spotlight cone */
  var cxCenter = w * 0.5, feetY = h * 0.89;
  if (night >= 2 && !blackout) {
    var spot = c.createRadialGradient(cxCenter, feetY, 8, cxCenter, feetY, h * 0.34);
    spot.addColorStop(0, 'rgba(242,230,208,0.22)');
    spot.addColorStop(1, 'rgba(242,230,208,0)');
    c.fillStyle = spot;
    c.beginPath();
    c.ellipse(cxCenter, feetY, w * 0.2, h * 0.12, 0, 0, TAU);
    c.fill();
  }

  /* 9. Draw Customer or Boss */
  var scale = clamp(h / 138, 1.35, 2.55);
  var blinkNow = (t % 3.6) > 3.45;

  if (G && G.phase === 'boss' && G.boss) {
    var b = G.boss;
    var morphFace = b.earlierFaces[b.morphIdx % b.earlierFaces.length];
    var darto = root.AM && root.AM.SIGNATURES ? root.AM.SIGNATURES.pak_darto : null;
    var bossX = cxCenter + (b.recoil > 0 ? Math.sin(t * 50) * 10 * b.recoil : 0);
    var bossY = feetY - (b.recoil > 0 ? 6 : 0);
    if (!blackout) {
      c.fillStyle = 'rgba(10,6,14,0.5)';
      c.beginPath(); c.ellipse(bossX, bossY + 2, 26 * scale, 7 * scale, 0, 0, TAU); c.fill();
    }
    var bFace = morphFace && morphFace.traits && morphFace.traits.face ? Object.assign({}, morphFace.traits.face) : {};
    bFace.top = 'kemeja'; bFace.acc = 'peci'; bFace.tall = 1.18; bFace.wide = 1.14;
    c.save();
    c.translate(bossX, bossY);
    fig(c, scale, {
      skin: darto ? darto.skin : '#c68a5a',
      hair: '#1a1210',
      shirt: darto ? darto.shirt : '#6a4828',
      gender: 'L',
      face: bFace,
      peci: true,
      redEyes: true,
      blink: false
    }, t, 0, false);
    c.restore();

    if (b.p === 2 && b.p2State === 'active' && b.p2Kind === 'laci') {
      var lx = w * 0.5 - 56, ly = h * 0.84, lw2 = 112, lh2 = h - ly - 4;
      c.fillStyle = '#363242';
      c.strokeStyle = PAL.amber;
      c.lineWidth = 3;
      c.fillRect(lx, ly, lw2, lh2);
      c.strokeRect(lx, ly, lw2, lh2);
      c.fillStyle = '#5ca878';
      c.fillRect(lx + 10, ly + 6, 32, 14);
      /* small tuyul hand reaching into drawer */
      c.fillStyle = '#a89a84';
      c.beginPath(); c.arc(lx + lw2 * 0.72, ly + 10, 9, 0, TAU); c.fill();
      c.fillStyle = PAL.cream;
      c.font = '900 11px system-ui';
      c.textAlign = 'center';
      c.fillText('TUTUP LACI!', lx + lw2 * 0.5, ly + lh2 - 5);
      pushHit('boss.laci', 'Tutup laci kasir', lx, ly, lw2, lh2);
    }
  } else if (activeDisplay) {
    var drawC = activeDisplay;
    var px = cxCenter, py = feetY, alpha = 1, rot = 0, scMult = 1;
    if (G.custPhase === 'entering' && drawC === enteringCust) {
      var progIn = clamp(1 - G.enterT / (G.enterDur || 0.9), 0, 1);
      var easeIn = 1 - Math.pow(1 - progIn, 3);
      px = lerp(doorX + doorW * 0.5, cxCenter, easeIn);
      py = feetY + Math.abs(Math.sin(progIn * Math.PI * 3)) * -5;
      alpha = clamp(progIn * 2.2, 0.2, 1);
    } else if (leavingEntry && drawC === leavingEntry.c) {
      var lp = clamp(leavingEntry.t / leavingEntry.dur, 0, 1);
      if (leavingEntry.how === 'caught') {
        alpha = 1 - lp;
        px = cxCenter + Math.sin(lp * 40) * 14 * (1 - lp);
        scMult = 1 - lp * 0.35;
        rot = lp * 0.25;
      } else if (leavingEntry.how === 'passed') {
        scMult = 1 + lp * 0.45;
        py = feetY + lp * 22;
        alpha = 1 - lp * 0.4;
      } else {
        px = lerp(cxCenter, doorX + doorW * 0.5, lp);
        alpha = 1 - lp;
      }
    }

    var breath = 1 + Math.sin(t * 2.2) * 0.012;
    var floatOff = drawC.floatFeet ? (-14 - Math.sin(t * 3.2) * 4) : 0;
    var hopOff = drawC.lk === 'pocong' ? Math.abs(Math.sin(t * 4.5)) * 6 : 0;

    c.save();
    c.globalAlpha = alpha;
    /* Shadow (N2+ only) */
    if (night >= 2 && !drawC.noShadow) {
      var shScale = drawC.lk === 'besar' ? 1.35 : drawC.lk === 'tuyul' ? 0.72 : 1;
      c.fillStyle = 'rgba(10,6,14,0.48)';
      c.beginPath();
      c.ellipse(px, py + 3, 22 * scale * shScale, 6 * scale * shScale, 0, 0, TAU);
      c.fill();
    }

    c.translate(px, py + floatOff - hopOff);
    c.rotate(rot + Math.sin(t * 1.1) * 0.014);
    c.scale(scMult, scMult * breath);
    fig(c, scale, {
      skin: drawC.traits.skin,
      hair: drawC.traits.hair,
      shirt: drawC.traits.shirt,
      gender: drawC.traits.gender,
      face: drawC.traits.face,
      float: drawC.floatFeet,
      redEyes: drawC.redEyes,
      lk: drawC.lk,
      wet: drawC.wet,
      basket: true,
      items: Math.min(3, (drawC.basket || []).length),
      blink: blinkNow
    }, t, 0, false);
    c.restore();

    /* N1: lower body sinks into darkness gradient */
    if (night === 1) {
      var darkMask = c.createLinearGradient(0, wallH - 12, 0, h);
      darkMask.addColorStop(0, 'rgba(17,12,25,0)');
      darkMask.addColorStop(0.55, 'rgba(17,12,25,0.88)');
      darkMask.addColorStop(1, 'rgba(17,12,25,1)');
      c.fillStyle = darkMask;
      c.fillRect(0, wallH - 12, w, h - wallH + 12);
    }

    /* Scene hit-regions for marking when at_desk */
    if (curCust) {
      var estH = 58 * scale * (curCust.traits.face && curCust.traits.face.tall ? curCust.traits.face.tall : 1) * (curCust.lk === 'besar' ? 1.24 : curCust.lk === 'tuyul' ? 0.68 : 1);
      var headY = py + floatOff - estH * 0.92;
      var hr = 11 * scale;
      pushHit('scene.eyes', 'Wajah & mata', px - hr * 1.3, headY - hr * 1.2, hr * 2.6, hr * 2.4);
      if (night >= 2) {
        pushHit('scene.feet', 'Kaki & bayangan', px - 28 * scale, py - 24 * scale, 56 * scale, 32 * scale);
      }
      if (night >= 5 && curCust.lk) {
        pushHit('scene.look', 'Postur janggal', px - 22 * scale, py - estH * 0.72, 44 * scale, estH * 0.5);
      }
    }
  }

  /* 10. Foreground counter ledge */
  var deskY = h - 10;
  c.fillStyle = PAL.wood;
  c.fillRect(0, deskY, w, 10);
  c.fillStyle = mix(PAL.wood, PAL.cream, 0.25);
  c.fillRect(0, deskY, w, 3);

  /* 11. Cold frost / N5 vignette / blackout / flashes */
  if (curCust && curCust.cold) {
    var cg = c.createRadialGradient(w * 0.5, h * 0.5, h * 0.22, w * 0.5, h * 0.5, h * 0.75);
    cg.addColorStop(0, 'rgba(152,222,242,0)');
    cg.addColorStop(1, 'rgba(80,170,220,0.28)');
    c.fillStyle = cg;
    c.fillRect(0, 0, w, h);
  }
  if (night === 5 && !isWonSunrise) {
    var nv = c.createRadialGradient(w * 0.5, h * 0.5, h * 0.28, w * 0.5, h * 0.5, h * 0.8);
    nv.addColorStop(0, 'rgba(180,20,30,0)');
    nv.addColorStop(1, 'rgba(140,12,24,0.32)');
    c.fillStyle = nv;
    c.fillRect(0, 0, w, h);
  }
  if (blackout) {
    c.fillStyle = 'rgba(8,5,12,0.86)';
    c.fillRect(0, 0, w, h);
    /* red eyes piercing darkness */
    for (var bx = -1; bx <= 1; bx += 2) {
      c.fillStyle = PAL.brightRed;
      c.beginPath(); c.arc(cxCenter + bx * 8 * scale, feetY - 58 * scale * 1.18 * 0.92, 4 * scale, 0, TAU); c.fill();
    }
  }
  if (G && G.uvOn) {
    c.fillStyle = 'rgba(110,70,240,0.14)';
    c.fillRect(0, 0, w, h);
  }
  if (G && G.flash > 0) {
    var fa = clamp(G.flash / 0.4, 0, 1) * 0.48;
    var fc = G.flashKind === 'catch' ? '152,222,242' : G.flashKind === 'pay' ? '232,184,74' : '255,48,48';
    c.fillStyle = 'rgba(' + fc + ',' + fa + ')';
    c.fillRect(0, 0, w, h);
  }

  /* 12. Highlight marked hit-regions */
  if (G && G.marks && G.marks.length) {
    for (var mi = 0; mi < hits.length; mi++) {
      if (G.marks.indexOf(hits[mi].key) >= 0) {
        drawMarkBox(c, hits[mi].x, hits[mi].y, hits[mi].w, hits[mi].h, t);
      }
    }
  }

  c.restore();
}

function hero(c, w, h, t) {
  var demo = {
    night: 4,
    phase: 'desk',
    custPhase: 'at_desk',
    clock: 23 * 3600 + 45 * 60,
    marks: [],
    customers: [{
      traits: {
        skin: '#d49a6a', hair: '#1a1210', shirt: '#2d8a4e', gender: 'L',
        face: { band: 'muda', head: 'square', hair: 'lurus', cut: 'cepak', top: 'ojol', bottom: 'jeans', foot: 'sneaker', glasses: 'none', mask: 'off', acc: 'ojol_helmet', eye: 'lebar', nose: 'mancung', mouth: 'senyum', tall: 1.0, wide: 1.0 }
      },
      basket: [{}, {}],
      temp: 27,
      clockBack: false,
      noReflect: false,
      floatFeet: false,
      noShadow: false,
      redEyes: false
    }],
    idx: 0
  };
  scene(c, w, h, demo, t);
  c.fillStyle = 'rgba(17,12,25,0.22)';
  c.fillRect(0, 0, w, h);
}

function drawBossSeal(cv, G, t) {
  if (!cv || !G || !G.boss) return;
  var c = cv.getContext('2d'), w = cv.width, h = cv.height;
  var cx = w / 2, cy = h / 2, r = Math.min(w, h) * 0.39;
  c.clearRect(0, 0, w, h);
  var b = G.boss;

  /* Outer seal ring */
  c.strokeStyle = PAL.wallHi;
  c.lineWidth = 14;
  c.beginPath(); c.arc(cx, cy, r, 0, TAU); c.stroke();

  /* Target green arc */
  var a0 = (b.sealTarget - b.sealWidth / 2) * TAU - Math.PI / 2;
  var a1 = (b.sealTarget + b.sealWidth / 2) * TAU - Math.PI / 2;
  c.strokeStyle = PAL.mint;
  c.lineWidth = 16;
  c.beginPath(); c.arc(cx, cy, r, a0, a1); c.stroke();

  /* Center seal text */
  c.fillStyle = PAL.red;
  c.strokeStyle = PAL.ink;
  c.lineWidth = 3;
  c.beginPath(); c.arc(cx, cy, r * 0.56, 0, TAU); c.fill(); c.stroke();
  c.fillStyle = PAL.cream;
  c.font = '900 12px system-ui';
  c.textAlign = 'center';
  c.textBaseline = 'middle';
  c.fillText('TUTUP TOKO', cx, cy - 8);
  c.fillStyle = PAL.amber;
  c.font = '900 15px system-ui';
  c.fillText(b.p3Hits + ' / ' + b.p3Need, cx, cy + 12);

  /* Rotating marker needle */
  var na = b.sealAngle * TAU - Math.PI / 2;
  var nx = cx + Math.cos(na) * r, ny = cy + Math.sin(na) * r;
  c.fillStyle = PAL.amber;
  c.strokeStyle = PAL.ink;
  c.lineWidth = 2.5;
  c.beginPath(); c.arc(nx, ny, 9, 0, TAU); c.fill(); c.stroke();
  void t;
}

root.AR = {
  PAL: PAL,
  TAU: TAU,
  clamp: clamp,
  lerp: lerp,
  hx: hx,
  PANTS: PANTS,
  pantsOf: pantsOf,
  mix: mix,
  hash: hash,
  drawFace: drawFace,
  fig: fig,
  drawKtpFace: drawKtpFace,
  drawMemoPortrait: drawMemoPortrait,
  drawBossSeal: drawBossSeal,
  scene: scene,
  hero: hero,
  hits: hits
};
})(typeof window !== 'undefined' ? window : global);
