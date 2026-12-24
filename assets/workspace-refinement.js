// Presentation only: reflects existing rendered data and section visibility.
(() => {
  const app = document.getElementById('app');
  if (!app) return;
  const sections = Array.from(app.querySelectorAll(':scope > section'));
  const buttons = Array.from(app.querySelectorAll('nav button[data-tab]'));
  function syncNavigation() {
    const current = sections.find(s => !s.classList.contains('hidden') && !s.hidden);
    buttons.forEach(b => {
      if (current && b.dataset.tab === current.id) b.setAttribute('aria-current', 'page');
      else b.removeAttribute('aria-current');
    });
  }
  const navObserver = new MutationObserver(syncNavigation);
  sections.forEach(s => navObserver.observe(s, {attributes:true, attributeFilter:['class','hidden']}));
  syncNavigation();
  const rows = document.getElementById('appointmentRows');
  function syncStatus() {
    rows?.querySelectorAll('tr').forEach(row => {
      const cell = row.cells[4];
      if (!cell) return;
      const status = cell.textContent.trim().toLowerCase();
      if (['scheduled','completed','cancelled'].includes(status)) cell.dataset.uiStatus = status;
      else delete cell.dataset.uiStatus;
    });
  }
  if (rows) new MutationObserver(syncStatus).observe(rows,{childList:true,subtree:true,characterData:true});
  syncStatus();
  const desc = document.getElementById('weatherDescription');
  const result = document.getElementById('weatherResult');
  function syncWeather() {
    if (!desc || !result) return;
    const text = desc.textContent.toLowerCase();
    result.dataset.uiWeather = /thunder/.test(text) ? 'storm' : /snow/.test(text) ? 'snow' : /rain|drizzle/.test(text) ? 'rain' : /fog/.test(text) ? 'fog' : /clear/.test(text) ? 'sun' : 'cloud';
  }
  if (desc) new MutationObserver(syncWeather).observe(desc,{childList:true,subtree:true,characterData:true});
  syncWeather();
})();
