/**
 * Student Club Management System
 * Interactive Client-Side JavaScript
 */

document.addEventListener('DOMContentLoaded', function () {
  // 1. Mobile Navigation Menu Toggle
  const navToggle = document.getElementById('navToggle');
  const navMenu = document.getElementById('navMenu');

  if (navToggle && navMenu) {
    navToggle.addEventListener('click', function () {
      navMenu.classList.toggle('active');
      const isExpanded = navMenu.classList.contains('active');
      navToggle.setAttribute('aria-expanded', isExpanded ? 'true' : 'false');
      navToggle.innerHTML = isExpanded ? '&#10005;' : '&#9776;';
    });
  }

  // 2. Password Visibility Toggle
  const togglePasswordBtns = document.querySelectorAll('.password-toggle-btn');
  togglePasswordBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      const targetInputId = btn.getAttribute('data-target');
      const targetInput = document.getElementById(targetInputId);
      if (targetInput) {
        if (targetInput.type === 'password') {
          targetInput.type = 'text';
          btn.textContent = 'Hide';
        } else {
          targetInput.type = 'password';
          btn.textContent = 'Show';
        }
      }
    });
  });

  // 3. Client-Side Student Registration Validation
  const registerForm = document.getElementById('registrationForm');
  if (registerForm) {
    registerForm.addEventListener('submit', function (e) {
      let isValid = true;
      clearFormErrors();

      const name = document.getElementById('student_name');
      const regNo = document.getElementById('register_number');
      const department = document.getElementById('department');
      const year = document.getElementById('year_of_study');
      const email = document.getElementById('email');
      const phone = document.getElementById('phone');
      const password = document.getElementById('password');
      const confirmPassword = document.getElementById('confirm_password');

      if (!name || name.value.trim() === '') {
        showError(name, 'Student Name is required.');
        isValid = false;
      }

      if (!regNo || regNo.value.trim() === '') {
        showError(regNo, 'Register Number is required.');
        isValid = false;
      }

      if (!department || department.value === '') {
        showError(department, 'Please select your department.');
        isValid = false;
      }

      if (!year || year.value === '') {
        showError(year, 'Please select your year of study.');
        isValid = false;
      }

      if (!email || !isValidEmail(email.value.trim())) {
        showError(email, 'Please enter a valid email address.');
        isValid = false;
      }

      if (!phone || phone.value.trim().length < 7) {
        showError(phone, 'Please enter a valid phone number (at least 7 digits).');
        isValid = false;
      }

      if (!password || password.value.length < 6) {
        showError(password, 'Password must be at least 6 characters long.');
        isValid = false;
      }

      if (!confirmPassword || password.value !== confirmPassword.value) {
        showError(confirmPassword, 'Passwords do not match.');
        isValid = false;
      }

      if (!isValid) {
        e.preventDefault();
      }
    });
  }

  // 4. Client-Side Login Validation
  const loginForm = document.getElementById('loginForm');
  if (loginForm) {
    loginForm.addEventListener('submit', function (e) {
      let isValid = true;
      clearFormErrors();

      const email = document.getElementById('email');
      const password = document.getElementById('password');

      if (!email || !isValidEmail(email.value.trim())) {
        showError(email, 'Please enter a valid email address.');
        isValid = false;
      }

      if (!password || password.value.trim() === '') {
        showError(password, 'Password cannot be empty.');
        isValid = false;
      }

      if (!isValid) {
        e.preventDefault();
      }
    });
  }

  // 5. Real-Time Club Search & Category Filter
  const clubSearchInput = document.getElementById('clubSearchInput');
  const clubCategoryFilter = document.getElementById('clubCategoryFilter');
  const clubCards = document.querySelectorAll('.club-card-item');

  function filterClubs() {
    if (!clubCards.length) return;
    const query = clubSearchInput ? clubSearchInput.value.toLowerCase().trim() : '';
    const category = clubCategoryFilter ? clubCategoryFilter.value.toLowerCase() : 'all';

    let matchCount = 0;
    clubCards.forEach(function (card) {
      const name = card.getAttribute('data-name')?.toLowerCase() || '';
      const cat = card.getAttribute('data-category')?.toLowerCase() || '';
      const desc = card.getAttribute('data-desc')?.toLowerCase() || '';
      const faculty = card.getAttribute('data-faculty')?.toLowerCase() || '';

      const matchesQuery = query === '' || name.includes(query) || desc.includes(query) || cat.includes(query) || faculty.includes(query);
      const matchesCat = category === 'all' || category === '' || cat === category;

      if (matchesQuery && matchesCat) {
        card.style.display = '';
        matchCount++;
      } else {
        card.style.display = 'none';
      }
    });

    const noResultsEl = document.getElementById('noClubsFound');
    if (noResultsEl) {
      noResultsEl.style.display = matchCount === 0 ? 'block' : 'none';
    }
  }

  if (clubSearchInput) clubSearchInput.addEventListener('input', filterClubs);
  if (clubCategoryFilter) clubCategoryFilter.addEventListener('change', filterClubs);

  // 6. Real-Time Event Search & Category Filter
  const eventSearchInput = document.getElementById('eventSearchInput');
  const eventCategoryFilter = document.getElementById('eventCategoryFilter');
  const eventCards = document.querySelectorAll('.event-card-item');

  function filterEvents() {
    if (!eventCards.length) return;
    const query = eventSearchInput ? eventSearchInput.value.toLowerCase().trim() : '';
    const category = eventCategoryFilter ? eventCategoryFilter.value.toLowerCase() : 'all';

    let matchCount = 0;
    eventCards.forEach(function (card) {
      const name = card.getAttribute('data-name')?.toLowerCase() || '';
      const cat = card.getAttribute('data-category')?.toLowerCase() || '';
      const club = card.getAttribute('data-club')?.toLowerCase() || '';
      const venue = card.getAttribute('data-venue')?.toLowerCase() || '';

      const matchesQuery = query === '' || name.includes(query) || club.includes(query) || venue.includes(query);
      const matchesCat = category === 'all' || category === '' || cat === category;

      if (matchesQuery && matchesCat) {
        card.style.display = '';
        matchCount++;
      } else {
        card.style.display = 'none';
      }
    });

    const noResultsEl = document.getElementById('noEventsFound');
    if (noResultsEl) {
      noResultsEl.style.display = matchCount === 0 ? 'block' : 'none';
    }
  }

  if (eventSearchInput) eventSearchInput.addEventListener('input', filterEvents);
  if (eventCategoryFilter) eventCategoryFilter.addEventListener('change', filterEvents);

  // 7. Generic Client-Side Table Filter (Admin Tables)
  const tableSearchInput = document.getElementById('tableSearchInput');
  if (tableSearchInput) {
    tableSearchInput.addEventListener('input', function () {
      const query = this.value.toLowerCase().trim();
      const rows = document.querySelectorAll('.data-table tbody tr');

      rows.forEach(function (row) {
        const text = row.innerText.toLowerCase();
        row.style.display = text.includes(query) ? '' : 'none';
      });
    });
  }

  // Helper: Email Validation
  function isValidEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
  }

  // Helper: Show Error Alert under Input
  function showError(inputElement, message) {
    if (!inputElement) return;
    inputElement.classList.add('is-invalid');
    inputElement.style.borderColor = '#EF4444';

    let errorDiv = document.createElement('div');
    errorDiv.className = 'form-error-msg';
    errorDiv.style.color = '#EF4444';
    errorDiv.style.fontSize = '0.8rem';
    errorDiv.style.marginTop = '4px';
    errorDiv.textContent = message;

    const parent = inputElement.parentElement;
    parent.appendChild(errorDiv);
  }

  // Helper: Clear Form Errors
  function clearFormErrors() {
    const errors = document.querySelectorAll('.form-error-msg');
    errors.forEach(function (e) { e.remove(); });

    const inputs = document.querySelectorAll('.form-control');
    inputs.forEach(function (input) {
      input.classList.remove('is-invalid');
      input.style.borderColor = '';
    });
  }

  // 8. Single-Page Club Expand/Collapse Toggles
  const toggleClubBtns = document.querySelectorAll('.toggle-club-btn');
  toggleClubBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      const targetId = btn.getAttribute('data-target');
      const targetBody = document.getElementById(targetId);
      if (targetBody) {
        const isCollapsed = targetBody.style.display === 'none';
        targetBody.style.display = isCollapsed ? 'grid' : 'none';
        const icon = btn.querySelector('.toggle-icon');
        const text = btn.querySelector('.toggle-text');
        if (icon) icon.innerHTML = isCollapsed ? '&#9650;' : '&#9660;';
        if (text) text.textContent = isCollapsed ? 'Collapse Details' : 'Expand Details';
      }
    });
  });

  const toggleAllClubsBtn = document.getElementById('toggleAllClubsBtn');
  if (toggleAllClubsBtn) {
    let allExpanded = true;
    toggleAllClubsBtn.addEventListener('click', function () {
      allExpanded = !allExpanded;
      const bodies = document.querySelectorAll('.club-expanded-body');
      bodies.forEach(function (body) {
        body.style.display = allExpanded ? 'grid' : 'none';
      });
      toggleClubBtns.forEach(function (btn) {
        const icon = btn.querySelector('.toggle-icon');
        const text = btn.querySelector('.toggle-text');
        if (icon) icon.innerHTML = allExpanded ? '&#9650;' : '&#9660;';
        if (text) text.textContent = allExpanded ? 'Collapse Details' : 'Expand Details';
      });
      const allIcon = document.getElementById('toggleAllIcon');
      const allText = document.getElementById('toggleAllText');
      if (allIcon) allIcon.innerHTML = allExpanded ? '&#9650;' : '&#9660;';
      if (allText) allText.textContent = allExpanded ? 'Collapse All' : 'Expand All';
    });
  }

  // 9. Smooth Scroll & Highlight for Target Hash (#club-X)
  function handleHashNavigation() {
    if (window.location.hash) {
      const targetEl = document.querySelector(window.location.hash);
      if (targetEl) {
        setTimeout(function () {
          targetEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
          targetEl.classList.add('highlight-target');
          // Ensure targeted club details are expanded
          const targetBody = targetEl.querySelector('.club-expanded-body');
          if (targetBody) {
            targetBody.style.display = 'grid';
            const toggleBtn = targetEl.querySelector('.toggle-club-btn');
            if (toggleBtn) {
              const icon = toggleBtn.querySelector('.toggle-icon');
              const text = toggleBtn.querySelector('.toggle-text');
              if (icon) icon.innerHTML = '&#9650;';
              if (text) text.textContent = 'Collapse Details';
            }
          }
          setTimeout(function () {
            targetEl.classList.remove('highlight-target');
          }, 2500);
        }, 150);
      }
    }
  }

  handleHashNavigation();
  window.addEventListener('hashchange', handleHashNavigation);
});

/**
 * Global Confirm Action Helper
 * Used before deleting records or leaving clubs
 */
function confirmAction(message) {
  return window.confirm(message || 'Are you sure you want to proceed with this action?');
}
