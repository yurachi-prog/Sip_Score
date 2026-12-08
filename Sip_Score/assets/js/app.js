/**
 * Sip Score — Minimalist UI Interactions
 */

document.addEventListener('DOMContentLoaded', () => {
  // Mobile nav toggle
  const navToggle = document.querySelector('[data-nav-toggle]');
  const navLinks = document.querySelector('[data-nav-links]');
  if (navToggle && navLinks) {
    navToggle.addEventListener('click', () => {
      const open = navLinks.classList.toggle('is-open');
      navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  // Direct Rating Segmented Tabs ("Rate Coffee Shop" vs "Rate Food / Drink")
  const tabButtons = document.querySelectorAll('[data-tab-target]');
  const tabPanes = document.querySelectorAll('[data-tab-pane]');

  function activateTab(tabName) {
    tabButtons.forEach((btn) => {
      const isMatch = btn.getAttribute('data-tab-target') === tabName;
      btn.classList.toggle('is-active', isMatch);
      btn.setAttribute('aria-selected', isMatch ? 'true' : 'false');
    });
    tabPanes.forEach((pane) => {
      pane.classList.toggle('is-active', pane.getAttribute('data-tab-pane') === tabName);
    });
  }

  tabButtons.forEach((btn) => {
    btn.addEventListener('click', () => {
      activateTab(btn.getAttribute('data-tab-target'));
    });
  });

  // Star rating text readout
  const ratingLabels = {
    '1': '1 / 5 — Poor',
    '2': '2 / 5 — Fair',
    '3': '3 / 5 — Good',
    '4': '4 / 5 — Very Good',
    '5': '5 / 5 — Excellent'
  };

  document.querySelectorAll('[data-star-picker]').forEach((picker) => {
    const statusEl = picker.parentElement?.querySelector('[data-rating-readout]');
    const inputs = picker.querySelectorAll('input[type="radio"]');

    const updateReadout = () => {
      if (!statusEl) return;
      const checked = picker.querySelector('input[type="radio"]:checked');
      statusEl.textContent = checked ? (ratingLabels[checked.value] || '') : '';
    };

    inputs.forEach((input) => input.addEventListener('change', updateReadout));
    updateReadout();
  });

  // Direct "Rate Shop" button from Coffee Shops cards on index.php
  const ratePanel = document.getElementById('rate-panel');
  const directCafeSelect = document.getElementById('direct-cafe-id');
  document.querySelectorAll('[data-rate-cafe-id]').forEach((btn) => {
    btn.addEventListener('click', () => {
      activateTab('shop');
      if (directCafeSelect) {
        directCafeSelect.value = btn.getAttribute('data-rate-cafe-id') || '';
      }
      if (ratePanel) {
        ratePanel.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }
    });
  });

  // Direct "Rate Item" button from Food & Drinks table on index.php
  const directFoodSelect = document.getElementById('direct-food-id');
  document.querySelectorAll('[data-rate-food-id]').forEach((btn) => {
    btn.addEventListener('click', () => {
      activateTab('food');
      if (directFoodSelect) {
        directFoodSelect.value = btn.getAttribute('data-rate-food-id') || '';
      }
      if (ratePanel) {
        ratePanel.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }
    });
  });

  // Direct "Rate" button on cafe.php menu items
  const cafeMenuSelect = document.getElementById('review-menu-item');
  const writeReviewPanel = document.getElementById('write-review-panel');
  document.querySelectorAll('[data-rate-item-id]').forEach((btn) => {
    btn.addEventListener('click', () => {
      if (!cafeMenuSelect) return;
      cafeMenuSelect.value = btn.getAttribute('data-rate-item-id') || '';
      if (writeReviewPanel) {
        writeReviewPanel.scrollIntoView({ behavior: 'smooth', block: 'center' });
        const titleInput = document.getElementById('review-title');
        if (titleInput) {
          setTimeout(() => titleInput.focus(), 300);
        }
      }
    });
  });

  // Demo quick-fill buttons on login.php
  document.querySelectorAll('[data-demo-email]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const emailField = document.getElementById('login-email');
      const passField = document.getElementById('login-password');
      if (emailField && passField) {
        emailField.value = btn.getAttribute('data-demo-email') || '';
        passField.value = 'password';
        emailField.focus();
      }
    });
  });
});
