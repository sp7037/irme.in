// admin/assets/admin.js
$(document).ready(function () {
  $('#mobile-toggle').click(function (e) {
    e.preventDefault();
    e.stopPropagation();
    $('.left-panel').toggleClass('active');
    $('body').toggleClass('sidebar-active');
  });

  $('.sidebar-overlay').click(function () {
    $('.left-panel').removeClass('active');
    $('body').removeClass('sidebar-active');
  });

  $('.dropdown-toggle').click(function (e) {
    e.preventDefault();
    e.stopPropagation();

    $('.dropdown').not($(this).parent()).removeClass('show');
    $('.dropdown-menu').not($(this).siblings('.dropdown-menu')).removeClass('show');

    $(this).parent('.dropdown').toggleClass('show');
    $(this).siblings('.dropdown-menu').toggleClass('show');
  });

  $(document).click(function (e) {
    if (!$(e.target).closest('.dropdown').length) {
      $('.dropdown').removeClass('show');
      $('.dropdown-menu').removeClass('show');
    }
  });

  $('.navbar-nav a').not('.dropdown-toggle').click(function () {
    if ($(window).width() <= 992) {
      $('.left-panel').removeClass('active');
      $('body').removeClass('sidebar-active');
    }
  });

  $(window).on('resize', function () {
    if ($(window).width() > 992) {
      $('.left-panel').removeClass('active');
      $('body').removeClass('sidebar-active');
    }
  });

  $('.dropdown-menu').click(function (e) {
    e.stopPropagation();
  });
});
