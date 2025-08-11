function setCookie(name, value, days) {
  const d = new Date();
  d.setTime(d.getTime() + (days*24*60*60*1000));
  const expires = "expires=" + d.toUTCString();
  document.cookie = name + "=" + encodeURIComponent(value) + ";" + expires + ";path=/";
}

function getCookie(name) {
  const cname = name + "=";
  const decodedCookie = decodeURIComponent(document.cookie);
  const ca = decodedCookie.split(';');
  for(let i = 0; i < ca.length; i++) {
    let c = ca[i];
    while (c.charAt(0) === ' ') c = c.substring(1);
    if (c.indexOf(cname) === 0) return c.substring(cname.length, c.length);
  }
  return "";
}

document.addEventListener('DOMContentLoaded', () => {
  const emailForm = document.getElementById('emailCaptureForm');
  const emailInput = document.getElementById('learnerEmail');
  if (emailForm && emailInput) {
    const existing = getCookie('learner_email');
    if (existing && !emailInput.value) emailInput.value = existing;
    emailForm.addEventListener('submit', (e) => {
      if (emailInput.value) setCookie('learner_email', emailInput.value, 90);
    });
  }

  const searchInput = document.getElementById('topicSearch');
  if (searchInput) {
    searchInput.addEventListener('input', () => {
      const q = searchInput.value.toLowerCase();
      document.querySelectorAll('[data-topic-card]')
        .forEach(card => {
          const hay = card.getAttribute('data-haystack') || '';
          card.style.display = hay.includes(q) ? '' : 'none';
        });
    });
  }
});