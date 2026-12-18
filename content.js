function injectButtons() {
  const articles = document.querySelectorAll('div[role="article"]');
  articles.forEach((article) => {
    if (article.dataset.hhInjected) return;

    // Шукаємо панель кнопок дій (Подобається / Коментувати / Поширити)
    const actionButtons = Array.from(article.querySelectorAll('div[role="button"]')).filter(btn => {
      const label = (btn.getAttribute('aria-label') || btn.innerText || '').toLowerCase();
      return label.includes('подобається') || label.includes('like') || label.includes('нравится') ||
             label.includes('коментувати') || label.includes('comment') || label.includes('комментировать');
    });

    if (actionButtons.length === 0) return;

    // Піднімаємося до спільного контейнера панелі дій
    const actionBar = actionButtons[0].parentElement?.parentElement;
    if (!actionBar) return;

    article.dataset.hhInjected = 'true';

    const wrapper = document.createElement('div');
    wrapper.className = 'hh-repost-wrapper';

    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'hh-repost-btn';
    btn.textContent = 'В HumHub';

    btn.addEventListener('click', (e) => {
      e.preventDefault();
      e.stopPropagation();
      toggleSpaceMenu(wrapper, article, btn);
    });

    wrapper.appendChild(btn);
    actionBar.appendChild(wrapper);
  });
}

function toggleSpaceMenu(wrapper, article, btn) {
  const existing = document.querySelector('.hh-space-dropdown');
  if (existing) {
    existing.remove();
    return;
  }

  chrome.storage.local.get(['spacesList', 'siteUrl', 'apiToken'], (data) => {
    if (!data.siteUrl || !data.apiToken || !data.spacesList) {
      btn.textContent = 'Немає налаштувань!';
      btn.style.backgroundColor = '#e67e22';
      setTimeout(() => { btn.textContent = 'В HumHub'; btn.style.backgroundColor = ''; }, 3000);
      return;
    }

    const lines = data.spacesList.split('\n').filter(l => l.includes('='));
    if (lines.length === 0) {
      btn.textContent = 'Помилка списку!';
      btn.style.backgroundColor = '#e67e22';
      setTimeout(() => { btn.textContent = 'В HumHub'; btn.style.backgroundColor = ''; }, 3000);
      return;
    }

    const dropdown = document.createElement('div');
    dropdown.className = 'hh-space-dropdown';

    lines.forEach(line => {
      const [id, ...nameParts] = line.split('=');
      const containerId = id.trim();
      const spaceName = nameParts.join('=').trim();

      const item = document.createElement('div');
      item.className = 'hh-space-item';
      item.textContent = `➔ ${spaceName}`;

      item.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();
        dropdown.remove();
        publishPost(article, containerId, btn);
      });

      dropdown.appendChild(item);
    });

    wrapper.appendChild(dropdown);

    setTimeout(() => {
      document.addEventListener('click', (ev) => {
        if (!wrapper.contains(ev.target)) dropdown.remove();
      }, { once: true });
    }, 50);
  });
}

async function publishPost(article, containerId, btn) {
  const seeMoreBtn = Array.from(article.querySelectorAll('div[role="button"]'))
    .find(el => /^(Ще|See more|Ещё)$/i.test(el.textContent.trim()));
  if (seeMoreBtn) {
    seeMoreBtn.click();
    await new Promise(r => setTimeout(r, 350));
  }

  const textBlocks = Array.from(article.querySelectorAll('div[data-ad-preview="message"], div[dir="auto"]'))
    .map(el => el.innerText.trim())
    .filter(t => t.length > 0 && !/^(Подобається|Коментувати|Поширити|Like|Comment|Share|В HumHub)$/i.test(t));
  const uniqueText = [...new Set(textBlocks)].join('\n\n');

  const postLinkEl = Array.from(article.querySelectorAll('a[href*="/posts/"], a[href*="/permalink/"], a[href*="story_fbid"], a[href*="/videos/"], a[href*="/photo"]'))[0];
  const postUrl = postLinkEl ? postLinkEl.href.split('?')[0] : window.location.href;

  const imageUrls = Array.from(article.querySelectorAll('img'))
    .filter(img => img.src && (img.src.includes('fbcdn') || img.src.startsWith('http')) && img.naturalWidth > 200 && img.naturalHeight > 150)
    .map(img => img.src);
  const uniqueImages = [...new Set(imageUrls)];

  const finalMessage = `${uniqueText}\n\n🔗 Джерело: ${postUrl}`.trim();

  btn.textContent = 'Відправка...';
  btn.disabled = true;

  try {
    chrome.runtime.sendMessage(
      {
        action: 'PUBLISH_TO_HUMHUB',
        containerId,
        message: finalMessage,
        imageUrls: uniqueImages
      },
      (response) => {
        btn.disabled = false;
        if (chrome.runtime.lastError) {
          btn.textContent = 'Оновіть F5!';
          btn.style.backgroundColor = '#dc3545';
          console.error(chrome.runtime.lastError);
          return;
        }

        if (response && response.success) {
          btn.textContent = 'Опубліковано ✓';
          btn.style.backgroundColor = '#28a745';
        } else {
          btn.textContent = 'Помилка ✕';
          btn.style.backgroundColor = '#dc3545';
          console.error('HumHub Error:', response?.error);
          alert('Помилка HumHub: ' + (response?.error || 'Невідома помилка'));
        }
        setTimeout(() => {
          btn.textContent = 'В HumHub';
          btn.style.backgroundColor = '';
        }, 3500);
      }
    );
  } catch (err) {
    btn.disabled = false;
    btn.textContent = 'Оновіть F5!';
    btn.style.backgroundColor = '#dc3545';
  }
}

const observer = new MutationObserver(() => injectButtons());
observer.observe(document.body, { childList: true, subtree: true });
injectButtons();
