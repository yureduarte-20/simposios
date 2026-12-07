import './bootstrap';
import 'preline';

const initPreline = () => {
    if (window.HSStaticMethods) {
        window.HSStaticMethods.autoInit();
    }
};

document.addEventListener('DOMContentLoaded', initPreline);
document.addEventListener('livewire:navigated', initPreline);
