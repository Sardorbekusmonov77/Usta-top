const roleSelect = document.getElementById('role');
const masterFields = document.getElementById('master-fields');

function showRoleFields() {
  if (!roleSelect || !masterFields) return;
  masterFields.classList.toggle('hidden', roleSelect.value !== 'master');
}
if (roleSelect) {
  roleSelect.addEventListener('change', showRoleFields);
  showRoleFields();
}

// Tanlangan tilni brauzerda saqlash. Tarjima lug'ati keyingi versiyada kengaytirilishi mumkin.
const language = document.getElementById('language');
if (language) {
  language.value = localStorage.getItem('ustaTopLanguage') || 'uz';
  language.addEventListener('change', () => {
    localStorage.setItem('ustaTopLanguage', language.value);
    alert('Til tanlovi saqlandi. Hozircha asosiy interfeys o‘zbek tilida.');
  });
}
