/**
 * FitTrack Core UI Interactions — Phần Nguyễn Minh Khoa
 * - Hiện/ẩn mật khẩu (giữ focus & hỗ trợ bàn phím)
 * - Trạng thái đang gửi form (giữ vững chiều rộng nút, chặn form chờ tích hợp)
 * - Khôi phục nút đang gửi khi trình duyệt Quay lại (pageshow), vẫn giữ khóa nút Chờ tích hợp
 * - Focus trap (Tab / Shift+Tab / Escape) + trả focus về nút mở cho Modal & Menu mobile
 * - Xem trước ảnh đại diện trước khi upload
 * - Công cụ tính nhanh BMI cho khách: chưa tính / kết quả mẫu / lỗi (ẩn kết quả cũ khi lỗi)
 * - Progressive scroll reveal: nội dung luôn đọc được kể cả khi JS chưa chạy
 */
(function () {
  'use strict';

  const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  const FOCUSABLE_SELECTOR = [
    'a[href]:not([tabindex="-1"])',
    'button:not([disabled]):not([tabindex="-1"])',
    'input:not([disabled]):not([type="hidden"]):not([tabindex="-1"])',
    'select:not([disabled]):not([tabindex="-1"])',
    'textarea:not([disabled]):not([tabindex="-1"])',
    '[tabindex]:not([tabindex="-1"])'
  ].join(', ');

  function getFocusable(container) {
    if (!container) return [];
    return Array.from(container.querySelectorAll(FOCUSABLE_SELECTOR)).filter(
      (el) => !el.hasAttribute('disabled') && el.offsetParent !== null
    );
  }

  function handleFocusTrap(container, event) {
    if (event.key !== 'Tab') return;
    const focusables = getFocusable(container);
    if (!focusables.length) return;

    const first = focusables[0];
    const last = focusables[focusables.length - 1];
    const active = document.activeElement;

    if (event.shiftKey) {
      if (active === first || !container.contains(active)) {
        event.preventDefault();
        last.focus();
      }
    } else if (active === last || !container.contains(active)) {
      event.preventDefault();
      first.focus();
    }
  }

  // 1. Toggle password visibility (giữ nguyên giá trị đang nhập và giữ focus)
  function initPasswordToggles() {
    document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const targetId = btn.getAttribute('data-toggle-password');
        const input = document.getElementById(targetId);
        if (!input) return;

        const isHidden = input.type === 'password';
        input.type = isHidden ? 'text' : 'password';
        btn.setAttribute('aria-pressed', String(isHidden));
        btn.setAttribute('aria-label', isHidden ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');

        const icon = btn.querySelector('i');
        if (icon) {
          icon.className = isHidden ? 'bi bi-eye-slash' : 'bi bi-eye';
        }
        btn.focus();
      });
    });
  }

  function initEmailDomainFeedback() {
    document.querySelectorAll('[data-email-domain]').forEach((field) => {
      const input = field.querySelector('input[type="email"]');
      const feedback = field.querySelector('[data-email-domain-error]');
      const serverError = field.querySelector('.invalid-feedback');
      const expectedDomain = field.dataset.emailDomain;
      const hintId = input.id + '_hint';

      function validateDomain(finished) {
        const email = input.value.trim().toLowerCase();
        const at = email.lastIndexOf('@');
        const domain = email.slice(at);
        const invalid = at >= 0 && domain !== expectedDomain && (finished || !expectedDomain.startsWith(domain));

        feedback.hidden = !invalid;
        input.classList.toggle('is-invalid', invalid);
        if (invalid) {
          input.setAttribute('aria-invalid', 'true');
        } else {
          input.removeAttribute('aria-invalid');
        }
        input.setAttribute('aria-describedby', invalid ? feedback.id + ' ' + hintId : hintId);
      }

      input.addEventListener('input', () => {
        serverError?.remove();
        validateDomain(false);
      });
      input.addEventListener('blur', () => {
        if (!serverError?.isConnected) validateDomain(true);
      });
    });
  }

  // 2. Stable submit loading state + BFCache pageshow reset (preserving Chờ tích hợp locks)
  function resetSubmittingButtons() {
    document.querySelectorAll('form[data-submit-loading] button[type="submit"]').forEach((btn) => {
      if (btn.getAttribute('data-pending-submit') === '1') {
        btn.classList.remove('is-submitting');
        btn.style.minWidth = '';
        btn.disabled = true;
        btn.setAttribute('aria-disabled', 'true');
        return;
      }
      if (btn.classList.contains('is-submitting')) {
        btn.classList.remove('is-submitting');
        btn.style.minWidth = '';
        btn.disabled = false;
        btn.removeAttribute('aria-disabled');
      }
    });
  }

  function initSubmitLoading() {
    document.querySelectorAll('form[data-submit-loading]').forEach((form) => {
      form.addEventListener('submit', (event) => {
        const action = (form.getAttribute('action') || '').trim();
        const btn = form.querySelector('button[type="submit"]');

        if (
          !action ||
          action === '#' ||
          (btn && (btn.disabled || btn.getAttribute('data-pending-submit') === '1'))
        ) {
          event.preventDefault();
          return;
        }
        if (!btn || btn.classList.contains('is-submitting')) return;

        btn.style.minWidth = `${btn.offsetWidth}px`;
        btn.classList.add('is-submitting');
        btn.setAttribute('disabled', 'disabled');
      });
    });

    // Khôi phục nút đang gửi khi người dùng bấm nút Quay lại của trình duyệt (BFCache)
    window.addEventListener('pageshow', resetSubmittingButtons);
  }

  // 3. Avatar image preview before upload
  function initAvatarPreview() {
    document.querySelectorAll('[data-avatar-input]').forEach((input) => {
      const previewId = input.getAttribute('data-avatar-input');
      const previewImg = document.getElementById(previewId);
      const errBox = document.getElementById(`${previewId}-error`);

      input.addEventListener('change', () => {
        if (errBox) errBox.textContent = '';
        const file = input.files && input.files[0];
        if (!file || !previewImg) return;

        const validTypes = ['image/jpeg', 'image/png', 'image/webp'];
        if (!validTypes.includes(file.type)) {
          if (errBox) errBox.textContent = 'Vui lòng chọn ảnh định dạng JPG, PNG hoặc WEBP.';
          input.value = '';
          return;
        }
        if (file.size > 2 * 1024 * 1024) {
          if (errBox) errBox.textContent = 'Ảnh đại diện tối đa 2MB.';
          input.value = '';
          return;
        }

        const reader = new FileReader();
        reader.onload = (e) => {
          previewImg.src = e.target.result;
        };
        reader.readAsDataURL(file);
      });
    });
  }

  // 4. Shared Bootstrap Confirm Modal: Tab / Shift+Tab / Escape + focus return + pending guard
  function initConfirmModal() {
    const modalEl = document.getElementById('ftConfirmModal');
    if (!modalEl) return;

    const titleEl = modalEl.querySelector('[data-confirm-title]');
    const messageEl = modalEl.querySelector('[data-confirm-message]');
    const targetNameEl = modalEl.querySelector('[data-confirm-target]');
    const pendingEl = modalEl.querySelector('[data-confirm-pending]');
    const formEl = modalEl.querySelector('[data-confirm-form]');
    const methodEl = modalEl.querySelector('[data-confirm-method]');
    const expectedFields = modalEl.querySelectorAll('[data-confirm-value]');
    const submitBtn = modalEl.querySelector('[data-confirm-submit]');
    const cancelBtn = modalEl.querySelector('[data-confirm-cancel]');

    let lastTriggerEl = null;

    modalEl.addEventListener('keydown', (event) => {
      if (!modalEl.classList.contains('show')) return;
      handleFocusTrap(modalEl, event);
    });

    modalEl.addEventListener('shown.bs.modal', () => {
      if (cancelBtn) cancelBtn.focus();
    });

    modalEl.addEventListener('hidden.bs.modal', () => {
      if (lastTriggerEl && document.contains(lastTriggerEl)) {
        lastTriggerEl.focus();
      }
      lastTriggerEl = null;
    });

    document.addEventListener('click', (event) => {
      const trigger = event.target.closest('[data-confirm-trigger]');
      if (!trigger) return;

      event.preventDefault();
      lastTriggerEl = trigger;

      const actionUrl = (trigger.getAttribute('data-action') || '#').trim();
      const isPending = trigger.getAttribute('data-pending') === '1' || actionUrl === '#' || actionUrl === '';
      const method = (trigger.getAttribute('data-method') || 'POST').toUpperCase();
      const title = trigger.getAttribute('data-title') || 'Xác nhận thao tác';
      const targetName = trigger.getAttribute('data-target-name') || '';
      const message = trigger.getAttribute('data-message') || 'Bạn có chắc chắn muốn thực hiện thao tác này?';
      const confirmLabel = trigger.getAttribute('data-confirm-label') || 'Xác nhận';
      const tone = trigger.getAttribute('data-tone') || 'danger';

      if (titleEl) titleEl.textContent = title;
      if (targetNameEl) {
        targetNameEl.textContent = targetName;
        targetNameEl.classList.toggle('d-none', !targetName);
      }
      if (messageEl) messageEl.textContent = message;
      if (pendingEl) pendingEl.classList.toggle('d-none', !isPending);
      if (formEl) formEl.setAttribute('action', actionUrl);
      if (methodEl) methodEl.value = method;

      expectedFields.forEach((field) => {
        const value = trigger.getAttribute(field.dataset.confirmValue);
        field.value = value ?? '';
        field.disabled = isPending || value === null;
      });

      if (submitBtn) {
        const labelSpan = submitBtn.querySelector('.btn-label');
        if (labelSpan) labelSpan.textContent = isPending ? 'Chờ tích hợp' : confirmLabel;
        submitBtn.className = 'btn ' + (tone === 'primary' ? 'btn-ft-primary' : 'btn-danger');
        submitBtn.classList.remove('is-submitting');
        submitBtn.style.minWidth = '';
        submitBtn.disabled = isPending;
        submitBtn.setAttribute('aria-disabled', String(isPending));
        if (isPending) submitBtn.setAttribute('data-pending-submit', '1');
        else submitBtn.removeAttribute('data-pending-submit');
      }

      if (window.bootstrap && window.bootstrap.Modal) {
        window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
      }
    });
  }

  // 5. Offcanvas Mobile Menu: Tab / Shift+Tab / Escape focus trap & focus return
  function initOffcanvasFocusTrap() {
    document.querySelectorAll('.offcanvas').forEach((canvasEl) => {
      let openerBtn = null;

      canvasEl.addEventListener('show.bs.offcanvas', (event) => {
        openerBtn = event.relatedTarget || document.activeElement;
      });

      canvasEl.addEventListener('shown.bs.offcanvas', () => {
        const focusables = getFocusable(canvasEl);
        if (focusables.length) focusables[0].focus();
      });

      canvasEl.addEventListener('keydown', (event) => {
        if (!canvasEl.classList.contains('show')) return;
        if (event.key === 'Escape' && window.bootstrap && window.bootstrap.Offcanvas) {
          event.preventDefault();
          window.bootstrap.Offcanvas.getOrCreateInstance(canvasEl).hide();
          return;
        }
        handleFocusTrap(canvasEl, event);
      });

      canvasEl.addEventListener('hidden.bs.offcanvas', () => {
        if (openerBtn && document.contains(openerBtn)) {
          openerBtn.focus();
        }
        openerBtn = null;
      });
    });
  }

  // 6. Guest Quick BMI Calculator (Landing Page): chưa tính -> có kết quả -> nhập lỗi (ẩn kết quả cũ)
  function initBmiCalculator() {
    const form = document.getElementById('ftBmiForm');
    if (!form) return;

    const heightInput = document.getElementById('bmiHeightCm');
    const weightInput = document.getElementById('bmiWeightKg');
    const errorEl = document.getElementById('bmiError');
    const emptyEl = document.getElementById('bmiEmptyNotice');
    const resultCard = document.getElementById('bmiResultCard');
    const valueEl = document.getElementById('bmiResultValue');
    const badgeEl = document.getElementById('bmiResultBadge');
    const descEl = document.getElementById('bmiResultDesc');

    function showError(msg, focusInput) {
      if (resultCard) resultCard.classList.add('d-none');
      if (emptyEl) emptyEl.classList.add('d-none');
      if (errorEl) {
        errorEl.textContent = msg;
        errorEl.classList.remove('d-none');
      }
      if (focusInput) focusInput.focus();
    }

    function classifyBmi(bmi) {
      if (bmi < 18.5) {
        return {
          label: 'Thiếu cân',
          badgeClass: 'ft-role-pill ft-badge-warning',
          desc: 'Cân nặng hiện thấp hơn mức khuyến nghị. Bạn có thể đặt mục tiêu tăng cân lành mạnh kết hợp tập nhẹ.'
        };
      }
      if (bmi < 25) {
        return {
          label: 'Bình thường',
          badgeClass: 'ft-role-pill ft-badge-success',
          desc: 'Chỉ số cơ thể đang ở vùng cân đối. Duy trì vận động đều đặn và chế độ ăn đủ chất sẽ giúp giữ phong độ bền vững.'
        };
      }
      if (bmi < 30) {
        return {
          label: 'Thừa cân',
          badgeClass: 'ft-role-pill ft-badge-warning',
          desc: 'Nên theo dõi cân nặng định kỳ, tăng đi bộ hoặc cardio nhẹ và kiểm soát lượng calo nạp mỗi ngày.'
        };
      }
      return {
        label: 'Béo phì',
        badgeClass: 'ft-role-pill ft-badge-danger',
        desc: 'Bạn nên xây dựng lộ trình giảm cân từ tốn, tập nhẹ vừa sức và tham khảo thêm ý kiến chuyên gia y tế khi cần.'
      };
    }

    form.addEventListener('submit', (e) => {
      e.preventDefault();
      const hCm = parseFloat(heightInput.value);
      const wKg = parseFloat(weightInput.value);

      if (Number.isNaN(hCm) || hCm < 80 || hCm > 250) {
        showError('Vui lòng nhập chiều cao hợp lệ trong khoảng 80 – 250 cm.', heightInput);
        return;
      }

      if (Number.isNaN(wKg) || wKg < 20 || wKg > 300) {
        showError('Vui lòng nhập cân nặng hợp lệ trong khoảng 20 – 300 kg.', weightInput);
        return;
      }

      if (errorEl) {
        errorEl.textContent = '';
        errorEl.classList.add('d-none');
      }
      if (emptyEl) emptyEl.classList.add('d-none');

      const hMeters = hCm / 100;
      const bmi = +(wKg / (hMeters * hMeters)).toFixed(1);
      const info = classifyBmi(bmi);

      if (valueEl) valueEl.textContent = bmi.toFixed(1);
      if (badgeEl) {
        badgeEl.className = info.badgeClass;
        badgeEl.textContent = info.label;
      }
      if (descEl) descEl.textContent = info.desc;
      if (resultCard) resultCard.classList.remove('d-none');
    });
  }

  // 7. Weight Log Form: phân biệt rõ chế độ Đang ghi vs Đang sửa + Hủy sửa + Ghi cân nặng
  function initWeightLogForm() {
    const form = document.getElementById('ftWeightForm');
    if (!form) return;

    const card = document.getElementById('formGhiCanNang');
    const titleEl = document.getElementById('weightFormTitle');
    const iconEl = document.getElementById('weightFormIcon');
    const editBadgeEl = document.getElementById('weightEditBadge');
    const cancelEditBtn = document.getElementById('weightCancelEditBtn');

    const existingDatesRaw = form.getAttribute('data-existing-dates') || '[]';
    let existingDates = [];
    try {
      existingDates = JSON.parse(existingDatesRaw);
    } catch (_) {
      existingDates = [];
    }

    const defaultDate = form.getAttribute('data-default-date') || '';
    const dateInput = document.getElementById('weightLogDate');
    const weightInput = document.getElementById('weightLogKg');
    const noteInput = document.getElementById('weightLogNote');
    const modeNotice = document.getElementById('weightModeNotice');
    const submitBtn = form.querySelector('button[type="submit"]');
    const submitLabel = submitBtn ? submitBtn.querySelector('.btn-label') : null;
    const isConnected = submitBtn ? submitBtn.getAttribute('data-pending-submit') !== '1' && !submitBtn.disabled : false;

    function formatIsoToDmy(iso) {
      const parts = String(iso || '').split('-');
      return parts.length === 3 ? `${parts[2]}/${parts[1]}/${parts[0]}` : iso;
    }

    function syncDateMode() {
      if (!dateInput) return;
      const val = dateInput.value;
      const isEditing = form.getAttribute('data-mode') === 'edit';
      const isExisting = existingDates.includes(val);
      const dmy = formatIsoToDmy(val);

      if (modeNotice) {
        if (isEditing) {
          modeNotice.classList.remove('d-none');
          modeNotice.textContent = `Bạn đang chỉnh sửa bản ghi ngày ${dmy}. Bấm "Hủy sửa" nếu muốn quay lại ghi mới.`;
        } else if (isExisting) {
          modeNotice.classList.remove('d-none');
          modeNotice.textContent = `Ngày ${dmy} đã có bản ghi — lưu sẽ cập nhật số đo của ngày này.`;
        } else {
          modeNotice.classList.add('d-none');
          modeNotice.textContent = '';
        }
      }

      if (submitLabel && isConnected) {
        if (isEditing) submitLabel.textContent = 'Lưu thay đổi';
        else submitLabel.textContent = isExisting ? 'Cập nhật bản ghi ngày này' : 'Lưu cân nặng';
      }
    }

    function scrollAndFocusForm() {
      const targetEl = card || form;
      targetEl.scrollIntoView({ behavior: prefersReducedMotion ? 'auto' : 'smooth', block: 'center' });
      if (weightInput) weightInput.focus();
    }

    function enterEditMode(dateVal, weightVal, noteVal) {
      form.setAttribute('data-mode', 'edit');
      if (card) card.classList.add('ft-card-editing');
      if (titleEl) titleEl.textContent = `Đang sửa bản ghi ngày ${formatIsoToDmy(dateVal)}`;
      if (iconEl) iconEl.className = 'bi bi-pencil-square text-success fs-5 flex-shrink-0';
      if (editBadgeEl) editBadgeEl.classList.remove('d-none');
      if (cancelEditBtn) cancelEditBtn.classList.remove('d-none');

      if (dateInput) {
        dateInput.value = dateVal;
        dateInput.readOnly = true;
      }
      if (weightInput) weightInput.value = weightVal;
      if (noteInput) noteInput.value = noteVal;

      syncDateMode();
      scrollAndFocusForm();
    }

    function exitEditMode(clearLoaded) {
      form.setAttribute('data-mode', 'create');
      if (card) card.classList.remove('ft-card-editing');
      if (titleEl) titleEl.textContent = 'Ghi cân nặng mới';
      if (iconEl) iconEl.className = 'bi bi-plus-circle text-success fs-5 flex-shrink-0';
      if (editBadgeEl) editBadgeEl.classList.add('d-none');
      if (cancelEditBtn) cancelEditBtn.classList.add('d-none');
      if (dateInput) dateInput.readOnly = false;

      if (clearLoaded) {
        if (dateInput && defaultDate) dateInput.value = defaultDate;
        if (weightInput) weightInput.value = '';
        if (noteInput) noteInput.value = '';
      }

      syncDateMode();
      scrollAndFocusForm();
    }

    if (dateInput) {
      dateInput.addEventListener('change', syncDateMode);
      syncDateMode();
    }

    if (cancelEditBtn) {
      cancelEditBtn.addEventListener('click', () => {
        exitEditMode(true);
      });
    }

    // Nút "Ghi cân nặng": nếu đang sửa -> thoát sửa & xóa dữ liệu cũ; nếu đang ghi mới -> chỉ cuộn về form giữ nguyên nội dung đang gõ
    document.querySelectorAll('[data-weight-new-trigger]').forEach((trigger) => {
      trigger.addEventListener('click', (event) => {
        event.preventDefault();
        if (form.getAttribute('data-mode') === 'edit') {
          exitEditMode(true);
        } else {
          scrollAndFocusForm();
        }
      });
    });

    document.querySelectorAll('[data-edit-weight]').forEach((btn) => {
      btn.addEventListener('click', () => {
        enterEditMode(
          btn.getAttribute('data-date') || '',
          btn.getAttribute('data-weight') || '',
          btn.getAttribute('data-note') || ''
        );
      });
    });
  }

  // 8. Progressive Scroll Reveal (content visible by default; only below-fold animates when JS runs)
  function initScrollRevealAndCountUp() {
    if (prefersReducedMotion || !('IntersectionObserver' in window)) return;

    const revealEls = Array.from(document.querySelectorAll('.ft-reveal'));
    const belowFold = revealEls.filter((el) => el.getBoundingClientRect().top > window.innerHeight * 0.92);

    belowFold.forEach((el) => el.classList.add('ft-reveal-init'));

    const observer = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            entry.target.classList.add('is-visible');
            observer.unobserve(entry.target);
          }
        });
      },
      { threshold: 0.08 }
    );
    belowFold.forEach((el) => observer.observe(el));

    window.setTimeout(() => {
      belowFold.forEach((el) => el.classList.add('is-visible'));
    }, 1800);

    document.querySelectorAll('[data-countup]').forEach((el) => {
      const target = parseFloat(el.getAttribute('data-countup'));
      const decimals = parseInt(el.getAttribute('data-decimals') || '0', 10);
      const suffix = el.getAttribute('data-suffix') || '';
      if (Number.isNaN(target)) return;

      const duration = 500;
      const startVal = target * 0.72;
      const start = performance.now();
      function step(now) {
        const p = Math.min(1, (now - start) / duration);
        const eased = 1 - Math.pow(1 - p, 3);
        const cur = startVal + (target - startVal) * eased;
        el.textContent = cur.toFixed(decimals) + suffix;
        if (p < 1) requestAnimationFrame(step);
      }
      requestAnimationFrame(step);
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    initPasswordToggles();
    initEmailDomainFeedback();
    initSubmitLoading();
    initAvatarPreview();
    initConfirmModal();
    initOffcanvasFocusTrap();
    initBmiCalculator();
    initWeightLogForm();
    initScrollRevealAndCountUp();
  });
})();
