import './bootstrap';
import 'preline';
import './custom-components';

const initPreline = () => {
    if (window.HSStaticMethods) {
        window.HSStaticMethods.autoInit();
    }
};

document.addEventListener('DOMContentLoaded', initPreline);
document.addEventListener('livewire:navigated', initPreline);
