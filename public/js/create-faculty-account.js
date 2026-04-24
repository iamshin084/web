/**
 * Create Account Page JavaScript
 * Handles form interactions, validations, and dynamic content
 */

(function () {
  'use strict';

  // DOM Elements
  const elements = {
    roleBtns: document.querySelectorAll('.role-btn'),
    panels: document.querySelectorAll('.form-panel'),
    studentTrack: document.getElementById('studentTrack'),
    studentGrade: document.getElementById('studentGrade'),
    studentSection: document.getElementById('studentSection'),
    facultyPhone: document.getElementById('facultyPhone'),
    studentPhone: document.querySelector('input[name="phone"]'),
    parentPhone: document.querySelector('input[name="parent_phone"]'),
    previewContainer: document.getElementById('subjectsPreviewList')
  };

  /**
   * Initialize all functionality
   */
  function init() {
    initRoleSwitching();
    initSectionFiltering();
    initPhoneValidation();
    initSubjectsPreview();
    initFormValidation();
  }

  /**
   * Handle role switching between Student and Faculty forms
   */
  function initRoleSwitching() {
    if (!elements.roleBtns.length || !elements.panels.length) return;

    elements.roleBtns.forEach(btn => {
      btn.addEventListener('click', function () {
        const role = this.dataset.role;

        // Update active button
        elements.roleBtns.forEach(b => b.classList.remove('active'));
        this.classList.add('active');

        // Show active panel
        elements.panels.forEach(panel => {
          if (panel.dataset.panel === role) {
            panel.classList.add('active');
          } else {
            panel.classList.remove('active');
          }
        });

        // Store preference
        localStorage.setItem('preferredAccountType', role);
      });
    });

    // Restore last preference
    const savedRole = localStorage.getItem('preferredAccountType');
    if (savedRole && savedRole === 'faculty') {
      const facultyBtn = document.querySelector('.role-btn[data-role="faculty"]');
      if (facultyBtn) facultyBtn.click();
    }
  }

  /**
   * Filter section options based on selected track and grade
   */
  function initSectionFiltering() {
    if (!elements.studentTrack || !elements.studentGrade || !elements.studentSection) return;

    function filterSections() {
      const track = elements.studentTrack.value;
      const grade = elements.studentGrade.value;

      Array.from(elements.studentSection.options).forEach(opt => {
        if (!opt.value) return;

        const optTrack = opt.dataset.track;
        const optGrade = opt.dataset.grade;

        if (optTrack === track && optGrade === grade) {
          opt.hidden = false;
          opt.disabled = false;
        } else {
          opt.hidden = true;
          opt.disabled = true;
          if (opt.selected) elements.studentSection.value = '';
        }
      });
    }

    elements.studentTrack.addEventListener('change', filterSections);
    elements.studentGrade.addEventListener('change', filterSections);

    // Initial filter
    filterSections();
  }

  /**
   * Validate and format phone numbers
   */
  function initPhoneValidation() {
    const validatePhone = function (e) {
      let value = this.value.replace(/\D/g, '');
      if (value.length > 11) value = value.slice(0, 11);
      this.value = value;

      // Add visual feedback
      if (value.length > 0 && value.length !== 11) {
        this.style.borderColor = '#ffc107';
        this.title = 'Phone number must be exactly 11 digits';
      } else if (value.length === 11 && !value.startsWith('09')) {
        this.style.borderColor = '#ffc107';
        this.title = 'Phone number must start with 09';
      } else if (value.length === 11 && value.startsWith('09')) {
        this.style.borderColor = '#28a745';
        this.title = '';
      } else {
        this.style.borderColor = '';
        this.title = '';
      }
    };

    const phoneFields = [elements.facultyPhone, elements.studentPhone, elements.parentPhone];
    phoneFields.forEach(field => {
      if (field) field.addEventListener('input', validatePhone);
    });
  }

  /**
   * Display subjects based on selected track and grade
   */
  function initSubjectsPreview() {
    if (!elements.studentTrack || !elements.studentGrade || !elements.previewContainer) return;

    // Get subjects data from the page
    const subjectsDataScript = document.querySelector('script[data-subjects]');
    let subjectsData = {};

    if (subjectsDataScript) {
      try {
        subjectsData = JSON.parse(subjectsDataScript.dataset.subjects || '{}');
      } catch (e) {
        console.warn('Failed to parse subjects data');
      }
    }

    function updatePreview() {
      const track = elements.studentTrack.value;
      const grade = elements.studentGrade.value;

      if (!track || !grade) {
        elements.previewContainer.innerHTML = '<span class="text-muted">Select track and grade to see subjects</span>';
        return;
      }

      const key = track + '|' + grade;
      const subjects = subjectsData[key] || [];

      if (subjects.length === 0) {
        elements.previewContainer.innerHTML = '<span class="text-muted">No subjects found for this track and grade</span>';
        return;
      }

      let html = '';
      subjects.forEach(subject => {
        html += `<span class="subject-badge" title="${escapeHtml(subject.subject_code || '')}">${escapeHtml(subject.subject_name)}</span>`;
      });
      elements.previewContainer.innerHTML = html;
    }

    elements.studentTrack.addEventListener('change', updatePreview);
    elements.studentGrade.addEventListener('change', updatePreview);

    // Initial update
    updatePreview();
  }

  /**
   * Add form validation before submission
   */
  function initFormValidation() {
    const studentForm = document.getElementById('studentForm');
    const facultyForm = document.getElementById('facultyForm');

    if (studentForm) {
      studentForm.addEventListener('submit', function (e) {
        const email = this.querySelector('input[name="email"]').value;
        const studentId = this.querySelector('input[name="student_id"]').value;
        const firstName = this.querySelector('input[name="first_name"]').value;
        const lastName = this.querySelector('input[name="last_name"]').value;
        const phone = this.querySelector('input[name="phone"]').value;

        // Validate email domain
        const allowedDomains = ['gmail.com', 'yahoo.com', 'outlook.com', 'yahoo.com.ph', 'outlook.ph'];
        const emailDomain = email.split('@')[1];
        if (!allowedDomains.includes(emailDomain)) {
          e.preventDefault();
          showError('Email domain not allowed. Use Gmail, Yahoo, or Outlook.');
          return false;
        }

        // Validate phone if provided
        if (phone && phone.length !== 11) {
          e.preventDefault();
          showError('Phone number must be exactly 11 digits.');
          return false;
        }

        // Validate required fields
        if (!studentId || !firstName || !lastName) {
          e.preventDefault();
          showError('Please fill in all required fields.');
          return false;
        }
      });
    }

    if (facultyForm) {
      facultyForm.addEventListener('submit', function (e) {
        const phone = this.querySelector('input[name="mobile_phone"]').value;

        if (phone && phone.length !== 11) {
          e.preventDefault();
          showError('Mobile phone must be exactly 11 digits.');
          return false;
        }
      });
    }
  }

  /**
   * Show error message
   */
  function showError(message) {
    const alertDiv = document.createElement('div');
    alertDiv.className = 'alert alert-danger';
    alertDiv.innerHTML = `
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="10"/>
                <line x1="12" y1="8" x2="12" y2="12"/>
                <line x1="12" y1="16" x2="12.01" y2="16"/>
            </svg>
            ${message}
        `;

    const container = document.querySelector('.create-account-container');
    const existingAlert = container.querySelector('.alert');
    if (existingAlert) existingAlert.remove();

    container.insertBefore(alertDiv, container.firstChild);

    setTimeout(() => {
      alertDiv.style.opacity = '0';
      setTimeout(() => alertDiv.remove(), 300);
    }, 5000);
  }

  /**
   * Escape HTML special characters
   */
  function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
  }

  // Initialize when DOM is ready
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();