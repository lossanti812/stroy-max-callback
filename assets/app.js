document.addEventListener('DOMContentLoaded', () => {
  
  // Маска ввода телефона +7 (XXX) XXX-XX-XX
  const phoneInputs = document.querySelectorAll('.phone-mask');
  phoneInputs.forEach(input => {
    input.addEventListener('input', function () {
      let matrix = '+7 (___) ___-__-__',
          i = 0,
          def = matrix.replace(/\D/g, ''),
          val = this.value.replace(/\D/g, '');
      
      if (def.length >= val.length) val = def;
      
      this.value = matrix.replace(/./g, function (a) {
        return /[_\d]/.test(a) && i < val.length ? val.charAt(i++) : i >= val.length ? '' : a;
      });
    });
  });

  // Модальное окно
  const modal = document.getElementById('callbackModal');
  document.querySelectorAll('[data-open-modal]').forEach(btn => {
    btn.addEventListener('click', () => modal.classList.add('active'));
  });
  document.querySelectorAll('[data-close-modal]').forEach(btn => {
    btn.addEventListener('click', () => modal.classList.remove('active'));
  });
  if (modal) {
    modal.addEventListener('click', (e) => {
      if (e.target === modal) modal.classList.remove('active');
    });
  }

  // Отправка формы
  const forms = document.querySelectorAll('.max-callback-form');
  forms.forEach(form => {
    form.addEventListener('submit', async function (e) {
      e.preventDefault();
      
      const submitBtn = this.querySelector('button[type="submit"]');
      const statusBox = this.querySelector('.form-status');
      const originalBtnText = submitBtn.textContent;

      submitBtn.disabled = true;
      submitBtn.textContent = 'Отправка заявки...';
      statusBox.textContent = '';
      statusBox.className = 'form-status';

      try {
        const formData = new FormData(this);
        const response = await fetch(this.getAttribute('action'), {
          method: 'POST',
          body: formData
        });

        const result = await response.json();

        if (result.success) {
          statusBox.textContent = result.message;
          statusBox.classList.add('success');
          this.reset();
        } else {
          statusBox.textContent = result.message || 'Ошибка при отправке.';
          statusBox.classList.add('error');
        }
      } catch (error) {
        statusBox.textContent = 'Ошибка соединения с сервером. Попробуйте позже.';
        statusBox.classList.add('error');
      } finally {
        submitBtn.disabled = false;
        submitBtn.textContent = originalBtnText;
      }
    });
  });
});
