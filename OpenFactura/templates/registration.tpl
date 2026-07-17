<link rel="stylesheet" href="{$RootDirectory}/modules/addons/OpenFactura/templates/css/main.css" />
<link rel="stylesheet" href="{$RootDirectory}/modules/addons/OpenFactura/templates/css/links.css" />
<link rel="stylesheet" href="{$RootDirectory}/modules/addons/OpenFactura/templates/css/forms.css" />
<link rel="stylesheet" href="{$RootDirectory}/modules/addons/OpenFactura/templates/css/modal.css" />
<link rel="stylesheet" href="{$RootDirectory}/modules/addons/OpenFactura/templates/css/tinyModal.css" />
<link rel="stylesheet" href="{$RootDirectory}/modules/addons/OpenFactura/templates/css/snackbar.min.css" />
<link rel="stylesheet" href="{$RootDirectory}/modules/addons/OpenFactura/templates/css/snackbar-overrides.css" />
<link rel="stylesheet" href="{$RootDirectory}/modules/addons/OpenFactura/templates/css/data-table-overrides.css" />
<link rel="stylesheet" href="{$RootDirectory}/modules/addons/OpenFactura/templates/css/daterangepicker-overrides.css" />

<script type="text/javascript" src="https://cdn.jsdelivr.net/jquery/latest/jquery.min.js"></script>
<script type="text/javascript" src="https://cdn.jsdelivr.net/momentjs/latest/moment.min.js"></script>
<script type="text/javascript" src="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js"></script>
<script type="text/javascript" src="{$RootDirectory}/modules/addons/OpenFactura/templates/js/tinyModal.min.js"></script>
<script type="text/javascript" src="{$RootDirectory}/modules/addons/OpenFactura/templates/js/snackbar.min.js"></script>
<link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css" />



<div class="of-whmcs">
  <header>
    <div class="wrapper">
      <div class="wrapper_content">
        <div class="header_flex">
          <a href="{$modulelink}" class="logo"></a>
          <nav>
            <a href="{$modulelink}" class="button icon">
              <i class="ico-settings"></i>
              Configuración
            </a>
            <a href="{$modulelink}&action=registration&view=sin-cuota" class="button active icon">
              <i class="ico-register"></i>
              Registro de autoservicio
            </a>
          </nav>
        </div>
      </div>
    </div>
  </header>


  <div class="wrapper">
    <div class="wrapper_content">
      <h1>Registro de autoservicio</h1>
      <div>
        <nav>
          <a href="{$modulelink}&action=registration&view=sin-cuota" class="button active icon">
            <i class="ico-register"></i>
            Facturación sin cuotas
          </a>
          <a href="{$modulelink}&action=registration&view=cuota" class="button">
            <i class="ico-register"></i>
            Facturación en cuotas
          </a>
        </nav>
      </div>
      <div id="contentArea"></div>
      <p>
        Cada invoice de WHMCS que se marque como pagado generará un enlace de autoservicio que se envía automáticamente
        al
        cliente. Desde este registro, podrás reenviar ese enlace al cliente o acceder a él. El enlace no requiere
        autenticación y cualquier persona que lo tenga podrá generar la boleta o factura electrónica asociada a la
        compra,
        o bien descargarla en caso de que ya haya sido generada.
      </p>
      
      <div class="linksBlock">
        <a href="#manual-invoice" class="tinymodal-modal link-blue">Agregar Invoice manualmente</a>
      </div>

      <div class="linksBlock">
        <label>Mostrando datos para: </label>
        <button id="daterange_table" name="daterange_table" class="link-blue">Seleccione rango</button>
        <button id="daterange_export" name="daterange_export" class="link-blue">Exportar CSV</button>
      </div>

    </div>

    <div id="manual-invoice" class="tinymodal-window ofModal">
      <div class="tinymodal-inner">
        <h2 class="ofModal__header">Ingrese el número de orden de compra</h2>
        <div class="ofModal__body">
            <div class="form-field form-field__pure temp-form-field--has-error">
              <div class="form-field__control">
                <input
                  type="text"
                  name="invoiceid"
                  id="invoiceid"
                  placeholder="Busqueda por ID"
                  required
                  class="form-field__input">
              </div>
              <div class="form-field__errors">
                  <div id='error-message' ></div>
              </div>
            </div>
        </div>
    
        <div class="ofModal__actions">
          <a href="" class="of-btn of-btn-primary of-btn-upcase js-tiny-close">Cancelar</a>
          <button id="send-invoice" class="of-btn of-btn-primary of-btn-upcase" tabindex="1">Agregar</button>
        </div>
      </div>
    </div>

    
<script>

  function formatDate(date, format = 'dd-mm-yyyy') {
    var dd = date.getDate();
    var mm = date.getMonth() + 1; //January is 0!
    var yyyy = date.getFullYear();
    if (dd < 10) {
      dd = '0' + dd;
    } 
    if (mm < 10) {
      mm = '0' + mm;
    }
    var finalDate = dd+"-"+mm+"-"+yyyy;
    if (format == 'yyyy-mm-dd') {
      finalDate = yyyy+"-"+mm+"-"+dd;
    }
    return finalDate;
  }

  function getDatesFromUrl(format = 'dd-mm-yyyy') {
    const urlParams = new URLSearchParams(window.location.search);
    const startDate = urlParams.get('startDate');
    const endDate = urlParams.get('endDate');
    const hour = ' 00:00:00'; // al generar Date sin hora le resta un dia
    var start = new Date('2019-01-01' + hour);
    var end = new Date();
    if (startDate && endDate) {
      start = new Date(startDate + hour);
      end = new Date(endDate + hour);
    }
    start = formatDate(start, format);
    end = formatDate(end, format);
    return {
      startDate: start,
      endDate: end
    }
  }

  var today = new Date();
  var dd = today.getDate();
  const dates = getDatesFromUrl();
  $('#daterange_table').daterangepicker(
    {
      opens: 'center',
      showDropdowns: true,
      linkedCalendars: false,
      startDate: dates.startDate, 
      endDate: dates.endDate,
      minDate: '01/01/2019',
      maxDate: today,
      locale: {
        format: 'DD/MM/YYYY',
        applyLabel: 'Aplicar',
        cancelLabel: 'Cancelar',
        "daysOfWeek": [
          "D",
          "L",
          "M",
          "M",
          "J",
          "V",
          "S"
        ],
        monthNames: ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'],
        monthNamesShort: ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'],
      }
    }
  );
  $("#daterange_export").click(function(){
    const dates = getDatesFromUrl(format = 'yyyy-mm-dd');
    window.location.href = "addonmodules.php?module=OpenFactura&action=exportCSV&view=sin-cuota&start="+dates.startDate+"&end="+dates.endDate;
  });
  $('#daterange_table').on('apply.daterangepicker', function(ev, picker) {
    window.location.href = "addonmodules.php?module=OpenFactura&action=registration&view=sin-cuota&startDate="+picker.startDate.format('YYYY-MM-DD')+"&endDate="+picker.endDate.format('YYYY-MM-DD');
  });
</script>


    <section class="has-table">
      <div class="OF-dataTable__wrapper">
        <div class="progressBar">
          <div class="indeterminate"></div>
        </div>
        <div>
          <span id="daterange_text"></span>
        </div>
        <table id="dataTable" class="OF-dataTable hover" style="width: 100%;"></table>
      </div>
    </section>
  </div>
</div>
<script src="{$RootDirectory}/modules/addons/OpenFactura/templates/js/main.js"></script>

<script>
  $(document).ready(function() {
    const links = document.querySelectorAll('a.tinymodal-modal');
    
    for (var i = 0; links.length > i; i++) {
      links[i].addEventListener("click", function (event) {
        event.preventDefault();
        const element = this.getAttribute("href");
        tinyModal.openModal(element, function () {
          document.getElementsByTagName('body')[0].classList.add('no-scroll');
        });
      });
    }
    
    const closeLinks = document.querySelectorAll('.js-tiny-close');

    [].forEach.call(closeLinks, function(link) {
      link.addEventListener('click', function(event) {
        event.preventDefault();
        const isShouldSubmitForm = link.classList.contains('js-submit');
        closeModal(isShouldSubmitForm);
      });
    });

    const dates = getDatesFromUrl();
    $("#daterange_table").html(dates.startDate + " a " + dates.endDate);
  });

  $('body').on('click', function(event) {
    if ( !$('body').hasClass('tinymodal-active') ) {
      document.getElementsByTagName('body')[0].classList.remove('no-scroll');
      let error=document.getElementById('error-message');
      error.innerText='';
      let invoice=document.getElementById('invoiceid');
      invoice.value='';
    }
  })

  function closeModal(isShouldSubmit) {
    tinyModal.closeModal(function(){
      if (isShouldSubmit) {
        
      }

      clearForm(this);

      document.getElementsByTagName('body')[0].classList.remove('no-scroll');
    });
  }

  function clearForm(htmlContainer) {
    const inputs = htmlContainer.querySelectorAll('input[type=text]');
    [].forEach.call(inputs, function(input) {
      input.value = '';
    });
  }
</script>

<script>
var input = document.getElementById("invoiceid");
input.addEventListener("keyup", function(event) {
  if (event.keyCode === 13) {
   event.preventDefault();
   document.getElementById("send-invoice").click();
  }
});
</script>


