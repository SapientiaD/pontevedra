(function($) {
  $(function() {
    $('#result-container').simplePagination({items_per_page: 20});
  });
})(jQuery);

function cerrar(data){
  id_input = this.window.document.getElementById('inputField').value;
  window.opener.document.getElementById(id_input).value = data;
  this.window.close();
}
