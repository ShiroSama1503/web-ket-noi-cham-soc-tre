// Thư viện vẽ sơ đồ SVG cho báo cáo (kiến trúc, use case, ERD, trạng thái).
// Mỗi sơ đồ là dữ liệu trong diagrams.js; render.mjs mở index.html?d=<id> và chụp PNG.
const NS = 'http://www.w3.org/2000/svg';
const C = {
  ink: '#1f2937', sub: '#475569', line: '#334155', faint: '#94a3b8',
  fill: '#f1f5f9', fill2: '#e6f4f1', head: '#d5ebe7', accent: '#0f766e',
  band: '#f8fafc', bandLine: '#cbd5e1', white: '#ffffff', ref: '#eceff3',
};
const FONT = "'Segoe UI', Arial, sans-serif";

function el(tag, attrs = {}, parent) {
  const e = document.createElementNS(NS, tag);
  for (const k in attrs) e.setAttribute(k, attrs[k]);
  if (parent) parent.appendChild(e);
  return e;
}

// Chữ nhiều dòng ("\n"), căn giữa theo chiều dọc quanh y.
function txt(p, x, y, s, o = {}) {
  const size = o.size || 14, lh = size * 1.3;
  const lines = String(s).split('\n');
  const t = el('text', {
    x, 'font-size': size, 'font-weight': o.weight || 400, 'text-anchor': o.anchor || 'middle',
    fill: o.fill || C.ink, 'font-family': FONT, 'font-style': o.italic ? 'italic' : 'normal',
  }, p);
  const y0 = o.top ? y : y - ((lines.length - 1) * lh) / 2;
  lines.forEach((l, i) => {
    const ts = el('tspan', { x, y: y0 + i * lh, 'dominant-baseline': 'central' }, t);
    ts.textContent = l;
  });
  return t;
}

function textWidth(svg, s, size = 14, weight = 400) {
  const t = el('text', { 'font-size': size, 'font-weight': weight, 'font-family': FONT }, svg);
  t.textContent = s;
  const w = t.getComputedTextLength();
  t.remove();
  return w;
}

function newSvg(w, h) {
  const root = document.getElementById('canvas');
  root.innerHTML = '';
  const svg = el('svg', { xmlns: NS, width: w, height: h, viewBox: `0 0 ${w} ${h}` }, root);
  el('rect', { x: 0, y: 0, width: w, height: h, fill: C.white }, svg);
  const defs = el('defs', {}, svg);
  const mk = (id, d, fill, w0 = 12, h0 = 10) => {
    const m = el('marker', { id, viewBox: `0 0 ${w0} ${h0}`, refX: w0, refY: h0 / 2, markerWidth: w0, markerHeight: h0, orient: 'auto-start-reverse', markerUnits: 'userSpaceOnUse' }, defs);
    el('path', { d, fill, stroke: C.line, 'stroke-width': 1.4, 'stroke-linejoin': 'round' }, m);
  };
  mk('arrow', 'M0,0 L12,5 L0,10 z', C.line);
  mk('open', 'M0,0 L12,5 L0,10', 'none');
  mk('tri', 'M0,0 L14,7 L0,14 z', C.white, 14, 14);
  return svg;
}

function title(svg, w, s) {
  txt(svg, w / 2, 28, s, { size: 20, weight: 700 });
}

// ---------- Hộp, mũi tên chung ----------
function box(p, x, y, w, h, head, body, o = {}) {
  el('rect', { x, y, width: w, height: h, rx: o.rx ?? 8, fill: o.fill || C.fill, stroke: o.stroke || C.line, 'stroke-width': o.sw || 1.4, 'stroke-dasharray': o.dash || '' }, p);
  if (body) {
    txt(p, x + w / 2, y + 22, head, { size: o.hs || 15, weight: 700, fill: o.hc || C.ink });
    txt(p, x + w / 2, y + 44 + ((body.split('\n').length - 1) * 16.9) / 2, body, { size: o.bs || 13, fill: C.sub });
  } else {
    txt(p, x + w / 2, y + h / 2, head, { size: o.hs || 15, weight: 700, fill: o.hc || C.ink });
  }
  return { x, y, w, h, cx: x + w / 2, cy: y + h / 2 };
}

function band(p, x, y, w, h, label, o = {}) {
  el('rect', { x, y, width: w, height: h, rx: 10, fill: o.fill || C.band, stroke: o.stroke || C.bandLine, 'stroke-width': 1.4, 'stroke-dasharray': o.dash || '' }, p);
  if (label) txt(p, x + 16, y + 18, label, { size: 13, weight: 700, anchor: 'start', fill: o.lc || C.sub });
}

// pts: [[x,y],...]; o.label đặt tại o.lx,o.ly hoặc giữa đoạn dài nhất
function arrow(p, pts, o = {}) {
  const d = pts.map((q, i) => (i ? 'L' : 'M') + q[0] + ',' + q[1]).join(' ');
  el('path', {
    d, fill: 'none', stroke: o.color || C.line, 'stroke-width': o.sw || 1.5,
    'stroke-dasharray': o.dash ? '6 4' : '',
    'marker-end': o.end === false ? '' : `url(#${o.head || 'arrow'})`,
    'marker-start': o.both ? `url(#${o.head || 'arrow'})` : '',
  }, p);
  if (o.label) {
    let lx = o.lx, ly = o.ly;
    if (lx === undefined) {
      let best = 0;
      for (let i = 1; i < pts.length; i++) {
        const L = Math.hypot(pts[i][0] - pts[i - 1][0], pts[i][1] - pts[i - 1][1]);
        if (L > best) { best = L; lx = (pts[i][0] + pts[i - 1][0]) / 2; ly = (pts[i][1] + pts[i - 1][1]) / 2; }
      }
    }
    label(p, lx, ly, o.label, o);
  }
}

function label(p, x, y, s, o = {}) {
  const size = o.ls || 12.5;
  const lines = s.split('\n');
  const w = Math.max(...lines.map((l) => textWidth(p.ownerSVGElement || p, l, size))) + 10;
  const h = lines.length * size * 1.3 + 6;
  el('rect', { x: x - w / 2, y: y - h / 2, width: w, height: h, fill: C.white, rx: 3 }, p);
  txt(p, x, y, s, { size, fill: o.lcolor || C.sub, italic: o.italic !== false });
}

// ---------- Use case ----------
function actor(p, a) {
  const { x, y } = a; // y = tâm thân
  const g = el('g', { stroke: C.line, 'stroke-width': 1.8, fill: 'none' }, p);
  el('circle', { cx: x, cy: y - 30, r: 11, fill: C.white }, g);
  el('line', { x1: x, y1: y - 19, x2: x, y2: y + 10 }, g);
  el('line', { x1: x - 18, y1: y - 9, x2: x + 18, y2: y - 9 }, g);
  el('line', { x1: x, y1: y + 10, x2: x - 14, y2: y + 32 }, g);
  el('line', { x1: x, y1: y + 10, x2: x + 14, y2: y + 32 }, g);
  txt(p, x, y + 50, a.label, { size: 14, weight: 700 });
}

function ellipsePoint(u, px, py) {
  const dx = px - u.x, dy = py - u.y;
  const t = 1 / Math.sqrt((dx / u.rx) ** 2 + (dy / u.ry) ** 2);
  return [u.x + dx * t, u.y + dy * t];
}

function useCase(spec) {
  const svg = newSvg(spec.w, spec.h);
  if (spec.title) title(svg, spec.w, spec.title);
  const b = spec.boundary;
  if (b) {
    el('rect', { x: b.x, y: b.y, width: b.w, height: b.h, fill: '#fbfdfd', stroke: C.line, 'stroke-width': 1.6 }, svg);
    txt(svg, b.x + b.w / 2, b.y + 20, b.title, { size: 15, weight: 700 });
  }
  (spec.groups || []).forEach((gp) => band(svg, gp.x, gp.y, gp.w, gp.h, gp.label, { dash: '5 4', fill: 'none' }));
  const A = {}, U = {};
  spec.actors.forEach((a) => { A[a.id] = a; });
  spec.ucs.forEach((u) => { U[u.id] = { rx: 112, ry: 30, ...u }; });
  const lines = el('g', {}, svg);
  (spec.assoc || []).forEach(([a, u]) => {
    const ac = A[a], uc = U[u];
    const ax = ac.x, ay = ac.y - 5;
    const ang = Math.atan2(uc.y - ay, uc.x - ax);
    const s = [ax + Math.cos(ang) * 30, ay + Math.sin(ang) * 30];
    const e = ellipsePoint(uc, ax, ay);
    el('line', { x1: s[0], y1: s[1], x2: e[0], y2: e[1], stroke: C.line, 'stroke-width': 1.3 }, lines);
  });
  (spec.gen || []).forEach(([c, pa]) => {
    const ch = A[c], par = A[pa];
    const down = ch.y < par.y; const s = down ? [ch.x, ch.y + 66] : [ch.x, ch.y - 44]; const e = down ? [par.x, par.y - 44] : [par.x, par.y + 66];
    arrow(lines, [s, e], { head: 'tri' });
  });
  (spec.rels || []).forEach((r) => {
    const f = U[r.from], t = U[r.to];
    const s = ellipsePoint(f, t.x, t.y), e = ellipsePoint(t, f.x, f.y);
    arrow(lines, [s, e], { dash: true, head: 'open', label: `«${r.type}»`, ls: 12 });
  });
  spec.ucs.forEach((u0) => {
    const u = U[u0.id];
    el('ellipse', { cx: u.x, cy: u.y, rx: u.rx, ry: u.ry, fill: u.fill || C.fill2, stroke: C.accent, 'stroke-width': 1.5 }, svg);
    txt(svg, u.x, u.y, u.label, { size: u.size || 13.5 });
  });
  spec.actors.forEach((a) => actor(svg, a));
  (spec.notes || []).forEach((t) => txt(svg, t.x, t.y, t.s, { size: 12.5, italic: true, fill: C.sub, anchor: t.anchor || 'start' }));
}

// ---------- ERD ----------
// tables: {id, x, y, ref?, cols:[[ten, kieu, khoa]]}; rels: {a, b, ca, cb, label?, sa?, sb?, via?}
// ca/cb: 'one' (||), 'zone' (0..1), 'many' (1..N), 'zmany' (0..N)
function erd(spec) {
  const svg = newSvg(spec.w, spec.h);
  if (spec.title) title(svg, spec.w, spec.title);
  (spec.groups || []).forEach((gp) => band(svg, gp.x, gp.y, gp.w, gp.h, gp.label, { dash: '5 4' }));
  const T = {};
  const RH = 22, HH = 30, FS = 12.5;
  spec.tables.forEach((t) => {
    const cols = t.cols || [['id', 'bigint', 'PK']];
    const wk = 46;
    const wn = Math.max(...cols.map((c) => textWidth(svg, c[0], FS, c[2] ? 600 : 400))) + 16;
    const wt = Math.max(...cols.map((c) => textWidth(svg, c[1], FS))) + 14;
    const wh = textWidth(svg, t.id, 14, 700) + 24;
    const w = Math.max(wk + wn + wt, wh, t.minw || 0);
    const h = t.ref ? Math.max(HH, t.h || 0) : HH + cols.length * RH;
    T[t.id] = { ...t, cols, w, h, wk, wn: w - wk - wt, wt };
  });
  const rg = el('g', {}, svg);
  // phân bổ điểm nối trên từng cạnh
  const ends = {};
  const sideOf = (A, B) => {
    const ox = A.x < B.x + B.w && B.x < A.x + A.w;
    if (ox) return A.y + A.h / 2 < B.y + B.h / 2 ? ['b', 't'] : ['t', 'b'];
    return A.x < B.x ? ['r', 'l'] : ['l', 'r'];
  };
  const R = spec.rels.map((r) => {
    const A = T[r.a], B = T[r.b];
    const [sa0, sb0] = sideOf(A, B);
    const rr = { ...r, A, B, sa: r.sa || sa0, sb: r.sb || sb0 };
    (ends[r.a + rr.sa] ||= []).push({ r: rr, end: 'a' });
    (ends[r.b + rr.sb] ||= []).push({ r: rr, end: 'b' });
    return rr;
  });
  for (const k in ends) {
    const list = ends[k];
    const horiz = 'tb'.includes(k.slice(-1));
    list.sort((p, q) => {
      const o = (e) => (e.end === 'a' ? e.r.B : e.r.A);
      const P = o(p), Q = o(q);
      return horiz ? P.x + P.w / 2 - (Q.x + Q.w / 2) : P.y + P.h / 2 - (Q.y + Q.h / 2);
    });
    list.forEach((e, i) => { e.r['f' + e.end] = e.r['o' + e.end] ?? (i + 1) / (list.length + 1); });
  }
  const pt = (t, s, f) => {
    if (s === 'l') return [t.x, t.y + Math.min(t.h - 8, Math.max(8, t.h * f))];
    if (s === 'r') return [t.x + t.w, t.y + Math.min(t.h - 8, Math.max(8, t.h * f))];
    if (s === 't') return [t.x + t.w * f, t.y];
    return [t.x + t.w * f, t.y + t.h];
  };
  const dir = { l: [-1, 0], r: [1, 0], t: [0, -1], b: [0, 1] };
  R.forEach((r) => {
    const rowY = (t, name) => {
      const i = t.ref ? -1 : t.cols.findIndex((c) => c[0] === name);
      return i < 0 ? null : t.y + HH + i * RH + RH / 2;
    };
    let p1 = pt(r.A, r.sa, r.fa), p2 = pt(r.B, r.sb, r.fb);
    // Đầu "nhiều" cắm đúng vào dòng cột khóa ngoại; đầu "một" cắm vào dòng khóa chính.
    if (r.col && 'lr'.includes(r.sb)) { const y = rowY(r.B, r.col); if (y != null) p2 = [p2[0], y]; }
    if ('lr'.includes(r.sa) && !r.A.ref && r.pk !== false) { const y = rowY(r.A, 'id'); if (y != null) p1 = [p1[0], y]; }
    const d1 = dir[r.sa], d2 = dir[r.sb];
    const s1 = [p1[0] + d1[0] * 26, p1[1] + d1[1] * 26];
    const s2 = [p2[0] + d2[0] * 26, p2[1] + d2[1] * 26];
    let mid;
    if (r.via) mid = r.via;
    else if (d1[0] && d2[0]) {
      if (r.sa === r.sb) { const X = r.sa === 'r' ? Math.max(s1[0], s2[0]) : Math.min(s1[0], s2[0]); mid = [[X, s1[1]], [X, s2[1]]]; }
      else { const X = r.mx ?? (s1[0] + s2[0]) / 2; mid = [[X, s1[1]], [X, s2[1]]]; }
    } else if (d1[1] && d2[1]) {
      if (r.sa === r.sb) { const Y = r.sa === 'b' ? Math.max(s1[1], s2[1]) : Math.min(s1[1], s2[1]); mid = [[s1[0], Y], [s2[0], Y]]; }
      else { const Y = r.my ?? (s1[1] + s2[1]) / 2; mid = [[s1[0], Y], [s2[0], Y]]; }
    } else if (d1[0]) mid = [[s2[0], s1[1]]];
    else mid = [[s1[0], s2[1]]];
    let pts = [p1, s1, ...mid, s2, p2];
    if (r.via) {
      // Nối vuông góc: chèn điểm gấp khi hai điểm liên tiếp không thẳng hàng.
      const q = [p1, s1];
      const seq = [...r.via];
      seq.forEach((v) => {
        const a = q[q.length - 1], b0 = q[q.length - 2];
        if (a[0] !== v[0] && a[1] !== v[1]) {
          const horizPrev = b0[1] === a[1];
          q.push(horizPrev ? [a[0], v[1]] : [v[0], a[1]]);
        }
        q.push(v);
      });
      const last = q[q.length - 1];
      if (last[0] !== s2[0] && last[1] !== s2[1]) q.push(d2[0] ? [last[0], s2[1]] : [s2[0], last[1]]);
      pts = [...q, s2, p2];
    }
    el('path', { d: pts.map((q, i) => (i ? 'L' : 'M') + q[0] + ',' + q[1]).join(' '), fill: 'none', stroke: C.line, 'stroke-width': 1.3 }, rg);
    crow(rg, p1, d1, r.ca);
    crow(rg, p2, d2, r.cb);
    if (r.label) {
      let q = r.lpos, best = -1;
      for (let i = 2; !q && i < pts.length - 1; i++) {
        const L = Math.hypot(pts[i][0] - pts[i - 1][0], pts[i][1] - pts[i - 1][1]);
        if (L > best) { best = L; q = null; r._l = [(pts[i][0] + pts[i - 1][0]) / 2, (pts[i][1] + pts[i - 1][1]) / 2]; }
      }
      q = q || r._l;
      label(rg, q[0], q[1], r.label, { ls: 11.5 });
    }
  });
  Object.values(T).forEach((t) => {
    const g = el('g', {}, svg);
    el('rect', { x: t.x, y: t.y, width: t.w, height: t.h, fill: t.ref ? C.ref : C.white, stroke: t.ref ? C.faint : C.accent, 'stroke-width': 1.5, rx: 4, 'stroke-dasharray': t.ref ? '5 3' : '' }, g);
    if (t.ref) { txt(g, t.x + t.w / 2, t.y + t.h / 2, t.id, { size: 14, weight: 700, fill: C.sub }); return; }
    el('rect', { x: t.x, y: t.y, width: t.w, height: HH, fill: C.head, stroke: C.accent, 'stroke-width': 1.5, rx: 4 }, g);
    txt(g, t.x + t.w / 2, t.y + HH / 2, t.id, { size: 14, weight: 700, fill: C.ink });
    t.cols.forEach((c, i) => {
      const y = t.y + HH + i * RH;
      if (i % 2) el('rect', { x: t.x + 0.75, y, width: t.w - 1.5, height: RH, fill: '#f7fafb' }, g);
      const key = c[2] || '';
      txt(g, t.x + 8, y + RH / 2, key, { size: 11, weight: 700, anchor: 'start', fill: key.includes('PK') ? '#b45309' : C.accent });
      txt(g, t.x + t.wk, y + RH / 2, c[0], { size: FS, anchor: 'start', weight: key ? 600 : 400, fill: C.ink });
      txt(g, t.x + t.w - 8, y + RH / 2, c[1], { size: 11.5, anchor: 'end', fill: C.faint });
    });
    el('line', { x1: t.x + t.wk - 6, y1: t.y + HH, x2: t.x + t.wk - 6, y2: t.y + t.h, stroke: '#dbe3e8' }, g);
  });
  if (spec.legend) legend(svg, spec.legend.x, spec.legend.y);
}

function crow(p, P, d, kind) {
  const n = [-d[1], d[0]];
  const at = (k, s = 0) => [P[0] + d[0] * k + n[0] * s, P[1] + d[1] * k + n[1] * s];
  const ln = (a, b) => el('line', { x1: a[0], y1: a[1], x2: b[0], y2: b[1], stroke: C.line, 'stroke-width': 1.4 }, p);
  const tick = (k) => ln(at(k, -7), at(k, 7));
  const circ = (k) => el('circle', { cx: at(k)[0], cy: at(k)[1], r: 4.5, fill: C.white, stroke: C.line, 'stroke-width': 1.4 }, p);
  const foot = () => { ln(at(14), at(0, -8)); ln(at(14), at(0, 8)); ln(at(14), at(0)); };
  if (kind === 'one') { tick(8); tick(14); }
  if (kind === 'zone') { tick(8); circ(19); }
  if (kind === 'many') { foot(); tick(19); }
  if (kind === 'zmany') { foot(); circ(20); }
}

function legend(svg, x, y) {
  const g = el('g', {}, svg);
  el('rect', { x, y, width: 370, height: 128, fill: C.white, stroke: C.bandLine, rx: 6 }, g);
  txt(g, x + 12, y + 116, 'UQ: giá trị duy nhất', { size: 12, anchor: 'start', fill: C.accent, weight: 700 });
  txt(g, x + 12, y + 16, 'Ký hiệu', { size: 12.5, weight: 700, anchor: 'start' });
  const rows = [['one', 'đúng một'], ['zone', 'không hoặc một'], ['many', 'một hoặc nhiều'], ['zmany', 'không hoặc nhiều']];
  rows.forEach(([k, s], i) => {
    const yy = y + 38 + i * 20;
    el('line', { x1: x + 14, y1: yy, x2: x + 74, y2: yy, stroke: C.line, 'stroke-width': 1.3 }, g);
    el('line', { x1: x + 74, y1: yy - 9, x2: x + 74, y2: yy + 9, stroke: C.faint, 'stroke-width': 2 }, g);
    crow(g, [x + 74, yy], [-1, 0], k);
    txt(g, x + 86, yy, s, { size: 12, anchor: 'start', fill: C.sub });
  });
  txt(g, x + 220, y + 38, 'PK: khóa chính', { size: 12, anchor: 'start', fill: '#b45309', weight: 700 });
  txt(g, x + 220, y + 58, 'FK: khóa ngoại', { size: 12, anchor: 'start', fill: C.accent, weight: 700 });
  el('rect', { x: x + 220, y: y + 72, width: 22, height: 14, fill: C.ref, stroke: C.faint, 'stroke-dasharray': '4 2' }, g);
  txt(g, x + 248, y + 79, 'bảng ở hình\nkhác', { size: 11, anchor: 'start', fill: C.sub });
}

// ---------- Sơ đồ trạng thái ----------
function stateDiagram(spec) {
  const svg = newSvg(spec.w, spec.h);
  if (spec.title) title(svg, spec.w, spec.title);
  const N = {};
  spec.nodes.forEach((n) => { N[n.id] = { w: 190, h: 58, ...n }; });
  const side = (n, s, f = 0.5) => {
    if (n.kind === 'start' || n.kind === 'end') {
      const r = 12; const dv = { l: [-1, 0], r: [1, 0], t: [0, -1], b: [0, 1] }[s];
      return [n.x + dv[0] * r, n.y + dv[1] * r];
    }
    if (s === 'l') return [n.x - n.w / 2, n.y - n.h / 2 + n.h * f];
    if (s === 'r') return [n.x + n.w / 2, n.y - n.h / 2 + n.h * f];
    if (s === 't') return [n.x - n.w / 2 + n.w * f, n.y - n.h / 2];
    return [n.x - n.w / 2 + n.w * f, n.y + n.h / 2];
  };
  const g = el('g', {}, svg);
  spec.edges.forEach((e) => {
    const a = side(N[e.from], e.sa, e.fa), b = side(N[e.to], e.sb, e.fb);
    const pts = [a, ...(e.via || []), b];
    arrow(g, pts, { label: e.label, lx: e.lx, ly: e.ly, dash: e.dash, ls: 12 });
  });
  Object.values(N).forEach((n) => {
    if (n.kind === 'start') { el('circle', { cx: n.x, cy: n.y, r: 12, fill: C.ink }, svg); return; }
    if (n.kind === 'end') {
      el('circle', { cx: n.x, cy: n.y, r: 13, fill: C.white, stroke: C.ink, 'stroke-width': 2 }, svg);
      el('circle', { cx: n.x, cy: n.y, r: 8, fill: C.ink }, svg);
      return;
    }
    el('rect', { x: n.x - n.w / 2, y: n.y - n.h / 2, width: n.w, height: n.h, rx: 16, fill: n.fill || C.fill2, stroke: C.accent, 'stroke-width': 1.6 }, svg);
    txt(svg, n.x, n.y - 9, n.label, { size: 14.5, weight: 700 });
    txt(svg, n.x, n.y + 12, n.code, { size: 11.5, fill: C.sub });
  });
  (spec.notes || []).forEach((t) => txt(svg, t.x, t.y, t.s, { size: 12.5, italic: true, fill: C.sub, anchor: t.anchor || 'middle' }));
}
