const { app, BrowserWindow, ipcMain } = require('electron');
const { spawn } = require('child_process');
const waitOn = require('wait-on');
const kill = require('tree-kill');

let phpProcess = null;
let previewWin = null;

const PORT = 8088;
const URL = `http://127.0.0.1:${PORT}/login.php`;

function startPhpServer() {
  const phpExe = 'C:\\xampp\\php\\php.exe';
  const projectPath = 'C:\\xampp\\htdocs\\rk_rental';

  phpProcess = spawn(phpExe, ['-S', `127.0.0.1:${PORT}`, '-t', projectPath], {
    windowsHide: true,
    stdio: 'ignore'
  });
}

async function createWindow() {
  startPhpServer();
  await waitOn({ resources: [`http-get://127.0.0.1:${PORT}/login.php`], timeout: 30000 });

  const win = new BrowserWindow({
    width: 1280,
    height: 800,
    autoHideMenuBar: true,
    webPreferences: {
      contextIsolation: false,
      nodeIntegration: true
    }
  });

  win.loadURL(URL);

  win.webContents.on('did-finish-load', () => {
    win.webContents.executeJavaScript(`
      try {
        const { ipcRenderer } = require('electron');
        window.electronPrintPreview = () => ipcRenderer.invoke('print-preview');
        window.electronNativePrint = () => ipcRenderer.invoke('print-native');
      } catch (e) {}
    `);
  });
}

app.whenReady().then(createWindow);

ipcMain.handle('print-preview', async (event) => {
  try {
    const pdfData = await event.sender.printToPDF({
      landscape: true,
      printBackground: true,
      marginsType: 0,
      pageSize: 'A4'
    });

    const pdfBase64 = pdfData.toString('base64');
    const html = `
      <!DOCTYPE html>
      <html>
      <head>
        <meta charset="utf-8" />
        <title>Print Preview</title>
        <style>
          body { margin: 0; background: #111; color: #fff; font-family: Arial, sans-serif; }
          .toolbar { display: flex; justify-content: flex-end; gap: 10px; padding: 10px; background: #1a1a1a; border-bottom: 1px solid #333; }
          .btn { background: #ff4d4d; color: #fff; border: none; padding: 8px 14px; border-radius: 6px; cursor: pointer; font-weight: 700; }
          .btn.secondary { background: #333; }
          .viewer { width: 100%; height: calc(100vh - 52px); }
        </style>
      </head>
      <body>
        <div class="toolbar">
          <button class="btn secondary" onclick="window.close()">CLOSE</button>
          <button class="btn" onclick="window.print()">PRINT</button>
        </div>
        <embed class="viewer" type="application/pdf" src="data:application/pdf;base64,${pdfBase64}" />
      </body>
      </html>
    `;

    if (previewWin && !previewWin.isDestroyed()) {
      previewWin.focus();
      return { ok: true };
    }

    previewWin = new BrowserWindow({
      width: 1000,
      height: 800,
      autoHideMenuBar: true
    });

    previewWin.loadURL(`data:text/html;base64,${Buffer.from(html).toString('base64')}`);
    previewWin.on('closed', () => { previewWin = null; });

    return { ok: true };
  } catch (err) {
    return { ok: false, error: err.message || 'Unknown error' };
  }
});

ipcMain.handle('print-native', async (event) => {
  try {
    await event.sender.print({
      silent: false,
      printBackground: true
    });
    return { ok: true };
  } catch (err) {
    return { ok: false, error: err.message || 'Unknown error' };
  }
});

function stopPhp() {
  if (phpProcess && phpProcess.pid) kill(phpProcess.pid);
}

app.on('before-quit', stopPhp);
app.on('window-all-closed', () => {
  stopPhp();
  if (process.platform !== 'darwin') app.quit();
});
