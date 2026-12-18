chrome.runtime.onMessage.addListener((request, sender, sendResponse) => {
  if (request.action === 'PUBLISH_TO_HUMHUB') {
    handlePublish(request)
      .then((res) => sendResponse({ success: true, data: res }))
      .catch((err) => sendResponse({ success: false, error: err.message }));
    return true;
  }
});

async function handlePublish({ containerId, message, imageUrls }) {
  const { siteUrl, apiToken } = await chrome.storage.local.get(['siteUrl', 'apiToken']);

  if (!siteUrl || !apiToken) {
    throw new Error('Не вказано URL сайту або API токен');
  }

  const tokenParam = encodeURIComponent(apiToken);

  // 1. Створюємо пост у вибраному контейнері HumHub (передаємо токен через URL і заголовок)
  const createPostRes = await fetch(`${siteUrl}/api/v1/post/container/${containerId}?access-token=${tokenParam}`, {
    method: 'POST',
    headers: {
      'Authorization': `Bearer ${apiToken}`,
      'Content-Type': 'application/json',
      'Accept': 'application/json'
    },
    body: JSON.stringify({
      data: {
        message: message
      }
    })
  });

  if (!createPostRes.ok) {
    const errText = await createPostRes.text();
    throw new Error(`HTTP ${createPostRes.status}: ${errText}`);
  }

  const postData = await createPostRes.json();
  const postId = postData.id;

  // 2. Якщо в пості є картинки — завантажуємо їх і прикріплюємо до поста
  if (postId && imageUrls && imageUrls.length > 0) {
    const formData = new FormData();
    let attachedCount = 0;

    for (let i = 0; i < imageUrls.length; i++) {
      try {
        const imgResp = await fetch(imageUrls[i]);
        if (!imgResp.ok) continue;
        const blob = await imgResp.blob();
        const ext = blob.type.includes('png') ? 'png' : 'jpg';
        formData.append('files[]', blob, `fb_image_${i + 1}.${ext}`);
        attachedCount++;
      } catch (e) {
        console.warn('Не вдалося завантажити фото:', imageUrls[i], e);
      }
    }

    if (attachedCount > 0) {
      await fetch(`${siteUrl}/api/v1/post/${postId}/upload-files?access-token=${tokenParam}`, {
        method: 'POST',
        headers: {
          'Authorization': `Bearer ${apiToken}`,
          'Accept': 'application/json'
        },
        body: formData
      });
    }
  }

  return postData;
}
