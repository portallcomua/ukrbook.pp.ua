document.addEventListener('DOMContentLoaded', () => {
  chrome.storage.local.get(['siteUrl', 'apiToken', 'spacesList'], (data) => {
    if (data.siteUrl) document.getElementById('siteUrl').value = data.siteUrl;
    if (data.apiToken) document.getElementById('apiToken').value = data.apiToken;
    if (data.spacesList) document.getElementById('spacesList').value = data.spacesList;
  });

  document.getElementById('saveBtn').addEventListener('click', () => {
    const siteUrl = document.getElementById('siteUrl').value.trim().replace(/\/+$/, '');
    const apiToken = document.getElementById('apiToken').value.trim();
    const spacesList = document.getElementById('spacesList').value.trim();

    chrome.storage.local.set({ siteUrl, apiToken, spacesList }, () => {
      const status = document.getElementById('status');
      status.textContent = 'Налаштування збережено!';
      setTimeout(() => status.textContent = '', 2000);
    });
  });
});
