/**
 * Travel Expense Splitter — TripSplit
 * Vanilla JavaScript
 */

document.addEventListener('DOMContentLoaded', function () {

    /* ─── Mobile Nav Toggle ─── */
    var navToggle = document.getElementById('navToggle');
    var navLinks  = document.querySelector('.navbar-links');

    if (navToggle && navLinks) {
        navToggle.addEventListener('click', function () {
            navLinks.classList.toggle('open');
        });
    }

    /* ─── User Dropdown ─── */
    var userMenuBtn = document.getElementById('userMenuBtn');
    var userDropdown = document.getElementById('userDropdown');

    if (userMenuBtn && userDropdown) {
        userMenuBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            userDropdown.classList.toggle('show');
        });

        document.addEventListener('click', function (e) {
            if (!userDropdown.contains(e.target) && e.target !== userMenuBtn) {
                userDropdown.classList.remove('show');
            }
        });
    }

    /* ─── Auto-dismiss alerts after 5s ─── */
    var alerts = document.querySelectorAll('.alert');
    alerts.forEach(function (alert) {
        setTimeout(function () {
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-8px)';
            alert.style.transition = 'opacity 0.3s, transform 0.3s';
            setTimeout(function () { alert.remove(); }, 300);
        }, 5000);
    });

    /* ─── Split Type Tabs (expense create/edit) ─── */
    var splitTabs   = document.querySelectorAll('.split-tab');
    var equalPanel  = document.getElementById('splitEqual');
    var customPanel = document.getElementById('splitCustom');

    splitTabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            splitTabs.forEach(function (t) { t.classList.remove('active'); });
            tab.classList.add('active');

            var target = tab.getAttribute('data-target');

            if (target === 'equal' && equalPanel && customPanel) {
                equalPanel.style.display  = 'block';
                customPanel.style.display = 'none';
            } else if (target === 'custom' && equalPanel && customPanel) {
                equalPanel.style.display  = 'none';
                customPanel.style.display = 'block';
            }
        });
    });

    /* ─── Equal Split Auto-Calculate ─── */
    var amountInput  = document.getElementById('expenseAmount');
    var equalDisplay = document.getElementById('equalSplitAmount');

    if (amountInput && equalDisplay) {
        var memberCheckboxes = document.querySelectorAll('input[name="members[]"]');

        function updateEqualSplit() {
            var amount = parseFloat(amountInput.value) || 0;
            var checked = document.querySelectorAll('input[name="members[]"]:checked').length;

            if (checked > 0 && amount > 0) {
                var share = (amount / checked).toFixed(2);
                equalDisplay.textContent = share + ' per person (' + checked + ' members)';
            } else {
                equalDisplay.textContent = 'Select members and enter an amount';
            }
        }

        amountInput.addEventListener('input', updateEqualSplit);
        memberCheckboxes.forEach(function (cb) {
            cb.addEventListener('change', updateEqualSplit);
        });

        updateEqualSplit();
    }

    /* ─── Custom Split Validation ─── */
    var expenseForm = document.getElementById('expenseForm');

    if (expenseForm) {
        expenseForm.addEventListener('submit', function (e) {
            var splitType = document.querySelector('.split-tab.active');
            if (!splitType) return;

            var type = splitType.getAttribute('data-target');

            if (type === 'equal') {
                var checked = document.querySelectorAll('input[name="members[]"]:checked').length;
                if (checked === 0) {
                    e.preventDefault();
                    showFormError('Please select at least one member for the split.');
                    return;
                }
            }

            if (type === 'custom') {
                var customInputs = document.querySelectorAll('.custom-share-input');
                var amount = parseFloat(amountInput.value) || 0;
                var total  = 0;

                customInputs.forEach(function (input) {
                    total += parseFloat(input.value) || 0;
                });

                if (Math.abs(total - amount) > 0.02) {
                    e.preventDefault();
                    showFormError(
                        'Custom shares (' + total.toFixed(2) + ') must equal the expense amount (' + amount.toFixed(2) + ').'
                    );
                    return;
                }
            }
        });
    }

    function showFormError(message) {
        var existing = document.querySelector('.form-error-alert');
        if (existing) existing.remove();

        var div = document.createElement('div');
        div.className = 'alert alert-error form-error-alert';
        div.innerHTML = message + '<button class="alert-close" onclick="this.parentElement.remove()">&times;</button>';

        var form = document.getElementById('expenseForm');
        if (form) {
            form.parentNode.insertBefore(div, form);
            div.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    }

    /* ─── Delete confirmations ─── */
    var deleteLinks = document.querySelectorAll('[data-confirm]');
    deleteLinks.forEach(function (el) {
        el.addEventListener('click', function (e) {
            if (!confirm(el.getAttribute('data-confirm'))) {
                e.preventDefault();
            }
        });
    });

    /* ─── Close mobile menu on link click ─── */
    if (navLinks) {
        navLinks.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () {
                navLinks.classList.remove('open');
            });
        });
    }

});
