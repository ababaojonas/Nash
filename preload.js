const { contextBridge, ipcRenderer } = require('electron');

const api = {
  electronPrintPreview: () => ipcRenderer.invoke('print-preview'),
  electronNativePrint: () => ipcRenderer.invoke('print-native')
};

try {
  contextBridge.exposeInMainWorld('electronPrintPreview', api.electronPrintPreview);
  contextBridge.exposeInMainWorld('electronNativePrint', api.electronNativePrint);
} catch (e) {
  // contextIsolation is disabled; fall back to direct window assignment
}

if (typeof window !== 'undefined') {
  if (!window.electronPrintPreview) window.electronPrintPreview = api.electronPrintPreview;
  if (!window.electronNativePrint) window.electronNativePrint = api.electronNativePrint;
}
