<style>
    .password-input-wrap {
        position: relative;
    }

    .password-input-wrap .form-control {
        padding-right: 40px;
    }

    .toggle-password-btn {
        position: absolute;
        right: 10px;
        top: 50%;
        transform: translateY(-50%);
        background: transparent;
        border: none;
        padding: 4px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        color: #6B7280;
    }

    .toggle-password-btn:hover,
    .toggle-password-btn:focus-visible {
        color: #0F4C45;
    }

    .toggle-password-btn svg {
        width: 20px;
        height: 20px;
        fill: none;
        stroke: currentColor;
        stroke-width: 1.6;
        stroke-linecap: round;
        stroke-linejoin: round;
    }
</style>

<script>
(() => {
    document.querySelectorAll('.toggle-password-btn').forEach((button) => {
        const input = document.getElementById(button.getAttribute('aria-controls'));
        const eyeOpen = button.querySelector('[data-password-eye-open]');
        const eyeClosed = button.querySelector('[data-password-eye-closed]');
        if (!input || !eyeOpen || !eyeClosed) {
            return;
        }

        button.addEventListener('click', () => {
            const showPassword = input.type === 'password';
            input.type = showPassword ? 'text' : 'password';
            button.setAttribute('aria-label', showPassword ? 'Ẩn mật khẩu' : 'Hiển thị mật khẩu');
            button.setAttribute('aria-pressed', String(showPassword));
            eyeOpen.hidden = showPassword;
            eyeClosed.hidden = !showPassword;
            input.focus();
        });
    });
})();
</script>
