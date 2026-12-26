import Alpine from 'alpinejs';
import Swal from 'sweetalert2';
import registerQcmStore from '../../public/js/passer-qcm/stores/qcmStore.js';
import registerQuestionComponent from '../../public/js/passer-qcm/components/questionComponent.js';
import registerTimerComponent from '../../public/js/passer-qcm/components/timerComponent.js';
import registerSidebarComponent from '../../public/js/passer-qcm/components/sidebarComponent.js';
import registerZoneCentraleComponent from '../../public/js/passer-qcm/components/zoneCentraleComponent.js';

window.Alpine = Alpine;
window.Swal = Swal;

registerQcmStore(Alpine);
registerQuestionComponent(Alpine);
registerTimerComponent(Alpine);
registerSidebarComponent(Alpine);
registerZoneCentraleComponent(Alpine);

Alpine.start();
