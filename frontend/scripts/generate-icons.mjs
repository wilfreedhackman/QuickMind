// Génère les icônes PNG de la PWA sans dépendance (zlib de Node).
// Usage : node scripts/generate-icons.mjs  → public/icons/*.png
// Motif : trois cartes empilées aux dégradés des workshops, sur fond « Nuit ».
import { deflateSync } from 'node:zlib'
import { mkdirSync, writeFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { fileURLToPath } from 'node:url'

const OUT = join(dirname(fileURLToPath(import.meta.url)), '..', 'public', 'icons')
const BG = [0x11, 0x11, 0x13]
const CARDS = [
  // [x, y, w, h, angle(rad), couleurs du dégradé] en unités d'une icône de 1×1
  {
    x: 0.5,
    y: 0.4,
    w: 0.5,
    h: 0.36,
    a: -0.28,
    c: [
      [0xc4, 0xf7, 0xd4],
      [0x5f, 0xe0, 0xa8],
      [0x2b, 0xc4, 0xc4],
    ],
  },
  {
    x: 0.5,
    y: 0.47,
    w: 0.5,
    h: 0.36,
    a: -0.1,
    c: [
      [0xff, 0xb3, 0xd9],
      [0xf0, 0x7b, 0xd0],
      [0xb3, 0x6b, 0xff],
    ],
  },
  {
    x: 0.5,
    y: 0.56,
    w: 0.5,
    h: 0.36,
    a: 0.08,
    c: [
      [0xa7, 0xe3, 0xff],
      [0x7f, 0xb2, 0xff],
      [0x8c, 0x7b, 0xff],
    ],
  },
]

const lerp = (a, b, t) => a + (b - a) * t
function gradient(stops, t) {
  t = Math.min(1, Math.max(0, t))
  const seg = t < 0.5 ? 0 : 1
  const u = seg === 0 ? t * 2 : (t - 0.5) * 2
  return stops[seg].map((v, i) => lerp(v, stops[seg + 1][i], u))
}
function roundRectInside(px, py, w, h, r) {
  const qx = Math.abs(px) - (w / 2 - r)
  const qy = Math.abs(py) - (h / 2 - r)
  const outside = Math.hypot(Math.max(qx, 0), Math.max(qy, 0)) + Math.min(Math.max(qx, qy), 0) - r
  return outside <= 0
}

/** @param full fond plein (maskable, Apple) ; scale réduit le motif pour la zone sûre. */
function render(size, { full, scale }) {
  const SS = 4
  const px = Buffer.alloc(size * size * 4)
  for (let y = 0; y < size; y++) {
    for (let x = 0; x < size; x++) {
      let r = 0,
        g = 0,
        b = 0,
        a = 0
      for (let sy = 0; sy < SS; sy++) {
        for (let sx = 0; sx < SS; sx++) {
          const u = (x + (sx + 0.5) / SS) / size
          const v = (y + (sy + 0.5) / SS) / size
          let col = null
          if (full || roundRectInside(u - 0.5, v - 0.5, 1, 1, 0.22)) col = BG
          for (const card of CARDS) {
            const cx = 0.5 + (card.x - 0.5) * scale
            const cy = 0.5 + (card.y - 0.5) * scale
            const dx = u - cx,
              dy = v - cy
            const cos = Math.cos(-card.a),
              sin = Math.sin(-card.a)
            const lx = dx * cos - dy * sin,
              ly = dx * sin + dy * cos
            const w = card.w * scale,
              h = card.h * scale
            if (roundRectInside(lx, ly, w, h, 0.06 * scale))
              col = gradient(card.c, (lx / w + ly / h + 1) / 2)
          }
          if (col) {
            r += col[0]
            g += col[1]
            b += col[2]
            a += 1
          }
        }
      }
      const n = SS * SS,
        i = (y * size + x) * 4
      px[i] = a ? Math.round(r / a) : 0
      px[i + 1] = a ? Math.round(g / a) : 0
      px[i + 2] = a ? Math.round(b / a) : 0
      px[i + 3] = Math.round((a / n) * 255)
    }
  }
  return png(size, px)
}

const CRC = new Uint32Array(256).map((_, n) => {
  let c = n
  for (let k = 0; k < 8; k++) c = c & 1 ? 0xedb88320 ^ (c >>> 1) : c >>> 1
  return c >>> 0
})
function crc32(buf) {
  let c = 0xffffffff
  for (const byte of buf) c = CRC[(c ^ byte) & 0xff] ^ (c >>> 8)
  return (c ^ 0xffffffff) >>> 0
}
function chunk(type, data) {
  const len = Buffer.alloc(4)
  len.writeUInt32BE(data.length)
  const td = Buffer.concat([Buffer.from(type), data])
  const crc = Buffer.alloc(4)
  crc.writeUInt32BE(crc32(td))
  return Buffer.concat([len, td, crc])
}
function png(size, rgba) {
  const ihdr = Buffer.alloc(13)
  ihdr.writeUInt32BE(size, 0)
  ihdr.writeUInt32BE(size, 4)
  ihdr[8] = 8 // profondeur
  ihdr[9] = 6 // RGBA
  const raw = Buffer.alloc((size * 4 + 1) * size)
  for (let y = 0; y < size; y++)
    rgba.copy(raw, y * (size * 4 + 1) + 1, y * size * 4, (y + 1) * size * 4)
  return Buffer.concat([
    Buffer.from([137, 80, 78, 71, 13, 10, 26, 10]),
    chunk('IHDR', ihdr),
    chunk('IDAT', deflateSync(raw, { level: 9 })),
    chunk('IEND', Buffer.alloc(0)),
  ])
}

mkdirSync(OUT, { recursive: true })
const targets = [
  ['icon-192.png', 192, { full: false, scale: 1 }],
  ['icon-512.png', 512, { full: false, scale: 1 }],
  ['icon-maskable-512.png', 512, { full: true, scale: 0.72 }],
  ['apple-touch-icon.png', 180, { full: true, scale: 0.85 }],
]
for (const [name, size, opts] of targets) {
  writeFileSync(join(OUT, name), render(size, opts))
  console.log(`public/icons/${name}`)
}
