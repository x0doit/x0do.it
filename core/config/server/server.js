const http = require('node:http');
const https = require('node:https');
const fs = require('node:fs');
const path = require('node:path');
const { Server } = require('socket.io');
const mysql = require('mysql2/promise');

function readRuntimeConfig() {
  const configPath = path.resolve(__dirname, '../realtime.json');
  if (!fs.existsSync(configPath)) return {};

  try {
    const config = JSON.parse(fs.readFileSync(configPath, 'utf8'));
    return config && typeof config === 'object' ? config : {};
  } catch (error) {
    console.warn(`[config] realtime.json ignored: ${error.message}`);
    return {};
  }
}

const runtimeConfig = readRuntimeConfig();
const PORT = Number.parseInt(process.env.PORT || '8101', 10);
const PROJECT_HOST = process.env.PROJECT_HOST || runtimeConfig.project_host || 'zeportfolio.local';
const PROJECT_ROOT = path.resolve(__dirname, '../../..');
const SSL_DIR = process.env.SSL_DIR || path.join('C:/OSPanel/data/ssl/projects', PROJECT_HOST);
const RUNTIME_ORIGINS = Array.isArray(runtimeConfig.origins)
  ? runtimeConfig.origins.map((origin) => String(origin).trim()).filter(Boolean)
  : [];
const DEFAULT_ORIGINS = RUNTIME_ORIGINS.length > 0 ? RUNTIME_ORIGINS : [
  `http://${PROJECT_HOST}`,
  `https://${PROJECT_HOST}`,
  'http://localhost',
  'http://127.0.0.1',
];

function readHttpsOptions() {
  const keyPath = process.env.SSL_KEY || path.join(SSL_DIR, 'cert.key');
  const certPath = process.env.SSL_CERT || path.join(SSL_DIR, 'cert.crt');

  if (!fs.existsSync(keyPath) || !fs.existsSync(certPath)) {
    return null;
  }

  try {
    return {
      key: fs.readFileSync(keyPath),
      cert: fs.readFileSync(certPath),
    };
  } catch (error) {
    console.warn(`[ssl] HTTPS disabled: ${error.message}`);
    return null;
  }
}

function readPhpDbConfig() {
  const configPath = path.resolve(__dirname, '../db.php');
  const source = fs.readFileSync(configPath, 'utf8');

  function readDefine(name) {
    const pattern = new RegExp(String.raw`define\s*\(\s*["']${name}["']\s*,\s*(?:'((?:\\.|[^'\\])*)'|"((?:\\.|[^"\\])*)")\s*\)`, 'm');
    const match = source.match(pattern);
    if (!match) return '';
    return match[1] !== undefined ? match[1].replace(/\\(['\\])/g, '$1') : match[2].replace(/\\(["\\$])/g, '$1');
  }

  const location = process.env.DB_HOST || readDefine('DBHOST') || '127.0.0.1';
  const address = /^(?:\[([^\]]+)\]|([^:]+)):([0-9]{1,5})$/.exec(location);
  return {
    host: address ? address[1] || address[2] : location.replace(/^\[|\]$/g, ''),
    port: Number(process.env.DB_PORT || address?.[3] || 3306),
    user: process.env.DB_USER || readDefine('DBUSER') || 'root',
    password: process.env.DB_PASS ?? readDefine('DBPASS') ?? '',
    database: process.env.DB_NAME || readDefine('DBNAME') || 'portfolio',
    prefix: process.env.DB_PREFIX || readDefine('DBPREFIX') || 'Just',
  };
}

function parseCookieHeader(header) {
  return String(header || '')
    .split(';')
    .map((part) => part.trim())
    .filter(Boolean)
    .reduce((cookies, part) => {
      const eq = part.indexOf('=');
      if (eq === -1) return cookies;
      const key = part.slice(0, eq).trim();
      const rawValue = part.slice(eq + 1).trim();
      try {
        cookies[key] = decodeURIComponent(rawValue);
      } catch {
        cookies[key] = rawValue;
      }
      return cookies;
    }, {});
}

function escapeHtml(value) {
  return String(value ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
}

function nl2br(value) {
  return escapeHtml(value).replace(/\r\n|\r|\n/g, '<br>');
}

function shortText(value, limit = 140) {
  const text = String(value ?? '').trim().replace(/\s+/g, ' ');
  return text.length > limit ? `${text.slice(0, limit - 1)}…` : text;
}

function relativeTime(timestamp) {
  const seconds = Math.max(0, Math.floor(Date.now() / 1000) - Number(timestamp || 0));
  if (seconds < 60) return 'только что';

  const minutes = Math.round(seconds / 60);
  if (minutes < 60) return `${minutes} мин. назад`;

  const hours = Math.round(seconds / 3600);
  if (hours < 24) return `${hours} ч. назад`;

  return new Intl.DateTimeFormat('ru-RU', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  }).format(new Date(Number(timestamp || 0) * 1000));
}

function buildPhoto(userId, photo) {
  const safeUserId = Number(userId);
  const safePhoto = path.basename(String(photo || '').replace(/\\/g, '/'));
  const fallback = '/design/x0doit/img/noava.svg';

  if (!safeUserId || !safePhoto) {
    return fallback;
  }

  const candidates = [`50_${safePhoto}`, `100_${safePhoto}`, safePhoto];
  for (const candidate of candidates) {
    const absolutePath = path.join(PROJECT_ROOT, 'uploads', 'accounts', String(safeUserId), 'photo', candidate);
    if (fs.existsSync(absolutePath)) {
      return `/uploads/accounts/${safeUserId}/photo/${candidate}`;
    }
  }

  return fallback;
}

function buildReplyToPayload(row) {
  const parentId = Number(row.parent_id || 0);
  if (!parentId || !row.parent_comment_id) return null;

  const parentName = `${row.parent_name || ''} ${row.parent_lastname || ''}`.trim() || 'Пользователь';
  const parentDeleted = Number(row.parent_deleted_at || 0) > 0;
  const parentText = parentDeleted ? 'Комментарий удален' : shortText(row.parent_text);

  return {
    id: Number(row.parent_comment_id),
    name: escapeHtml(parentName),
    alias: escapeHtml(row.parent_alias || ''),
    text: escapeHtml(parentText),
    deleted: parentDeleted,
  };
}

function buildCommentPayload(row) {
  const name = `${row.name || ''} ${row.lastname || ''}`.trim() || 'Пользователь';
  return {
    id: Number(row.id),
    post_id: Number(row.post_id),
    parent_id: Number(row.parent_id || 0),
    reply_to: buildReplyToPayload(row),
    user_id: Number(row.user_id),
    text: Number(row.deleted_at || 0) > 0 ? 'Комментарий удален' : nl2br(row.text),
    date: relativeTime(row.date),
    timestamp: Number(row.date || 0),
    edited_at: Number(row.edited_at || 0),
    edited_label: Number(row.edited_at || 0) > 0 ? `изменено ${relativeTime(row.edited_at)}` : '',
    deleted: Number(row.deleted_at || 0) > 0,
    name: escapeHtml(name),
    alias: escapeHtml(row.alias || ''),
    photo: buildPhoto(row.user_id, row.photo),
    can_edit: false,
    can_delete: false,
    permissions_known: false,
  };
}

function readOrigins() {
  const fromEnv = String(process.env.CORS_ORIGINS || '')
    .split(',')
    .map((origin) => origin.trim())
    .filter(Boolean);

  return fromEnv.length > 0 ? fromEnv : DEFAULT_ORIGINS;
}

const dbConfig = readPhpDbConfig();
const table = {
  accounts: `\`${dbConfig.prefix}_accounts\``,
  posts: `\`${dbConfig.prefix}_posts\``,
  comments: `\`${dbConfig.prefix}_comments\``,
};

const pool = mysql.createPool({
  host: dbConfig.host,
  port: dbConfig.port,
  user: dbConfig.user,
  password: dbConfig.password,
  database: dbConfig.database,
  waitForConnections: true,
  connectionLimit: Number.parseInt(process.env.DB_CONNECTION_LIMIT || '10', 10),
  charset: 'utf8mb4',
});

async function fetchCommentRow(commentId, postId = 0) {
  const filters = ['c.id = ?'];
  const params = [commentId];

  if (postId > 0) {
    filters.push('c.post_id = ?');
    params.push(postId);
  }

  const [rows] = await pool.execute(
    `SELECT c.id, c.post_id, c.parent_id, c.user_id, c.text, c.date, c.edited_at, c.deleted_at,
            a.name, a.lastname, a.alias, a.photo,
            pc.id AS parent_comment_id, pc.text AS parent_text, pc.deleted_at AS parent_deleted_at,
            pa.name AS parent_name, pa.lastname AS parent_lastname, pa.alias AS parent_alias
     FROM ${table.comments} c
     LEFT JOIN ${table.accounts} a ON c.user_id = a.user_id
     LEFT JOIN ${table.comments} pc ON c.parent_id = pc.id
     LEFT JOIN ${table.accounts} pa ON pc.user_id = pa.user_id
     WHERE ${filters.join(' AND ')}
     LIMIT 1`,
    params,
  );

  return rows[0] || null;
}

async function handleHttpRequest(req, res) {
  const origin = req.headers.origin;
  if (!origin || allowedOrigins.includes(origin)) {
    res.setHeader('Access-Control-Allow-Origin', origin || allowedOrigins[0]);
    res.setHeader('Access-Control-Allow-Credentials', 'true');
    res.setHeader('Access-Control-Allow-Methods', 'GET, OPTIONS');
    res.setHeader('Vary', 'Origin');
  }

  if (req.method === 'OPTIONS') {
    res.writeHead(204);
    res.end();
    return;
  }

  if (req.url === '/health') {
    try {
      await pool.query('SELECT 1');
      res.writeHead(200, { 'Content-Type': 'application/json; charset=utf-8' });
      res.end(JSON.stringify({ status: 'ok', service: 'x0doit-realtime' }));
    } catch (error) {
      res.writeHead(503, { 'Content-Type': 'application/json; charset=utf-8' });
      res.end(JSON.stringify({ status: 'error', message: error.message }));
    }
    return;
  }

  res.writeHead(404, { 'Content-Type': 'application/json; charset=utf-8' });
  res.end(JSON.stringify({ status: 'not_found' }));
}

const allowedOrigins = readOrigins();
const httpsOptions = readHttpsOptions();
const realtimeProtocol = httpsOptions ? 'https' : 'http';
const realtimeServer = httpsOptions
  ? https.createServer(httpsOptions, handleHttpRequest)
  : http.createServer(handleHttpRequest);

const io = new Server(realtimeServer, {
  cors: {
    origin(origin, callback) {
      if (!origin || allowedOrigins.includes(origin)) {
        callback(null, true);
        return;
      }
      callback(new Error(`Origin ${origin} is not allowed`));
    },
    credentials: true,
  },
  serveClient: true,
  transports: ['websocket', 'polling'],
});

io.use(async (socket, next) => {
  try {
    const cookies = parseCookieHeader(socket.handshake.headers.cookie);
    const auth = socket.handshake.auth || {};
    const userId = Number.parseInt(cookies.user_id || auth.user_id || '', 10);
    const hid = String(cookies.hid || auth.hid || '');

    if (!Number.isInteger(userId) || userId <= 0 || !hid) {
      socket.data.user = null;
      return;
    }

    const [rows] = await pool.execute(
      `SELECT user_id, hid, name, lastname, alias, photo, banned, \`groups\` FROM ${table.accounts} WHERE user_id = ? LIMIT 1`,
      [userId],
    );

    const user = rows[0];
    if (!user || String(user.hid) !== String(hid) || Number(user.banned) === 1) {
      socket.data.user = null;
      return;
    }

    socket.data.user = {
      user_id: Number(user.user_id),
      name: user.name || '',
      lastname: user.lastname || '',
      alias: user.alias || '',
      photo: user.photo || '',
      groups: Number(user.groups || 1),
    };
  } catch (error) {
    socket.data.user = null;
  } finally {
    next();
  }
});

io.on('connection', (socket) => {
  const user = socket.data.user;

  socket.on('post:join', async (payload = {}, ack) => {
    const postId = Number.parseInt(payload.post_id || '', 10);
    if (!Number.isInteger(postId) || postId <= 0) {
      if (typeof ack === 'function') ack({ status: 'error', message: 'invalid_post' });
      return;
    }

    try {
      const [rows] = await pool.execute(`SELECT id FROM ${table.posts} WHERE id = ? LIMIT 1`, [postId]);
      if (!rows[0]) {
        if (typeof ack === 'function') ack({ status: 'error', message: 'post_not_found' });
        return;
      }

      socket.join(`post:${postId}`);
      if (typeof ack === 'function') ack({ status: 'success', room: `post:${postId}` });
    } catch (error) {
      if (typeof ack === 'function') ack({ status: 'error', message: 'server_error' });
      console.error('[post:join]', error.message);
    }
  });

  socket.on('post:leave', (payload = {}) => {
    const postId = Number.parseInt(payload.post_id || '', 10);
    if (Number.isInteger(postId) && postId > 0) {
      socket.leave(`post:${postId}`);
    }
  });

  socket.on('comment:published', async (payload = {}, ack) => {
    if (!user) {
      if (typeof ack === 'function') ack({ status: 'error', message: 'unauthorized' });
      return;
    }

    const postId = Number.parseInt(payload.post_id || '', 10);
    const commentId = Number.parseInt(payload.comment_id || '', 10);

    if (!Number.isInteger(postId) || postId <= 0 || !Number.isInteger(commentId) || commentId <= 0) {
      if (typeof ack === 'function') ack({ status: 'error', message: 'invalid_comment' });
      return;
    }

    try {
      const [rows] = await pool.execute(
        `SELECT c.id, c.post_id, c.parent_id, c.user_id, c.text, c.date, c.edited_at, c.deleted_at,
                a.name, a.lastname, a.alias, a.photo,
                pc.id AS parent_comment_id, pc.text AS parent_text, pc.deleted_at AS parent_deleted_at,
                pa.name AS parent_name, pa.lastname AS parent_lastname, pa.alias AS parent_alias
         FROM ${table.comments} c
         LEFT JOIN ${table.accounts} a ON c.user_id = a.user_id
         LEFT JOIN ${table.comments} pc ON c.parent_id = pc.id
         LEFT JOIN ${table.accounts} pa ON pc.user_id = pa.user_id
         WHERE c.id = ? AND c.post_id = ? AND c.user_id = ?
         LIMIT 1`,
        [commentId, postId, user.user_id],
      );

      const comment = rows[0];
      if (!comment) {
        if (typeof ack === 'function') ack({ status: 'error', message: 'comment_not_found' });
        return;
      }

      const payloadToSend = buildCommentPayload(comment);
      socket.to(`post:${postId}`).emit('comment:new', payloadToSend);
      if (typeof ack === 'function') ack({ status: 'success' });
    } catch (error) {
      if (typeof ack === 'function') ack({ status: 'error', message: 'server_error' });
      console.error('[comment:published]', error.message);
    }
  });

  socket.on('comment:changed', async (payload = {}, ack) => {
    if (!user) {
      if (typeof ack === 'function') ack({ status: 'error', message: 'unauthorized' });
      return;
    }

    const postId = Number.parseInt(payload.post_id || '', 10);
    const commentId = Number.parseInt(payload.comment_id || '', 10);

    if (!Number.isInteger(commentId) || commentId <= 0) {
      if (typeof ack === 'function') ack({ status: 'error', message: 'invalid_comment' });
      return;
    }

    try {
      const comment = await fetchCommentRow(commentId, Number.isInteger(postId) && postId > 0 ? postId : 0);
      if (!comment) {
        if (typeof ack === 'function') ack({ status: 'error', message: 'comment_not_found' });
        return;
      }

      const canPublishChange = Number(comment.user_id) === user.user_id || Number(user.groups) === 7;
      if (!canPublishChange) {
        if (typeof ack === 'function') ack({ status: 'error', message: 'forbidden' });
        return;
      }

      const room = `post:${Number(comment.post_id)}`;
      const listeners = io.sockets.adapter.rooms.get(room)?.size || 0;
      io.to(room).emit('comment:update', buildCommentPayload(comment));
      if (typeof ack === 'function') ack({ status: 'success', listeners });
    } catch (error) {
      if (typeof ack === 'function') ack({ status: 'error', message: 'server_error' });
      console.error('[comment:changed]', error.message);
    }
  });

  socket.on('disconnect', (reason) => {
    console.log(`[disconnect] user=${user ? user.user_id : 'guest'} reason=${reason}`);
  });

  if (user) {
    socket.join(`user:${user.user_id}`);
    pool.execute(`UPDATE ${table.accounts} SET online = ? WHERE user_id = ?`, [
      Math.floor(Date.now() / 1000),
      user.user_id,
    ]).catch((error) => {
      console.error('[presence:update]', error.message);
    });
  }

  socket.emit('realtime:ready', {
    authenticated: Boolean(user),
    user_id: user ? user.user_id : 0,
    name: user ? `${user.name} ${user.lastname}`.trim() : '',
  });
});

realtimeServer.listen(PORT, () => {
  console.log(`x0do.it realtime server listening on ${realtimeProtocol}://0.0.0.0:${PORT}`);
  console.log(`Allowed origins: ${allowedOrigins.join(', ')}`);
});
