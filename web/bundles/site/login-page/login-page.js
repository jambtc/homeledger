$(function () {
  const hasOpenModal = $('.modal.show').length > 0;

  $('.modal-backdrop').remove();

  if (!hasOpenModal && $('body').hasClass('modal-open')) {
    $('body').removeClass('modal-open');
  }

  if (!$('body').hasClass('swal2-shown')) {
    $('.swal2-container').remove();
  }
});
