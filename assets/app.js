import './styles/app.css';

document.querySelectorAll('[data-copy]').forEach((button) => {
    button.addEventListener('click', async () => {
        const status = button.parentElement.querySelector('.copy-status');
        try {
            await navigator.clipboard.writeText(button.dataset.copy);
            status.textContent = 'Liste copiée';
        } catch {
            status.textContent = 'Copie impossible : autorisez l\'accès au presse-papiers';
        }
    });
});
