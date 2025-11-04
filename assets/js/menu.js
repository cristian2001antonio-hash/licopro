// assets/js/menu.js
(function ($) {
  "use strict";

  $(document).ready(function () {
    // ===== Materialize components (solo si existen en el DOM) =====
    var $sidenav = $("#slide-out");
    var $fabBtn  = $("#floating-menu");

    if ($(".sidenav").length) {
      $(".sidenav").sidenav({
        onCloseEnd: function () {
          $fabBtn.css("left", "10px");
        },
      });
    }

    if ($(".collapsible").length) {
      $(".collapsible").collapsible();
    }

    // Floating menu toggle (con existencia verificada)
    if ($fabBtn.length && $sidenav.length) {
      $fabBtn.on("click", function () {
        if ($sidenav.hasClass("show")) {
          $sidenav.removeClass("show").sidenav("close");
          $fabBtn.css("left", "10px");
        } else {
          $sidenav.addClass("show").sidenav("open");
          $fabBtn.css("left", "280px");
        }
      });

      // Cerrar al hacer click fuera
      $(document).on("click", function (event) {
        if (!$(event.target).closest("#slide-out, #floating-menu").length) {
          if ($sidenav.hasClass("show")) {
            $sidenav.removeClass("show").sidenav("close");
            $fabBtn.css("left", "10px");
          }
        }
      });

      // Botón cerrar dentro del sidenav (si está)
      $("#cerrar").on("click", function () {
        if ($sidenav.hasClass("show")) {
          $sidenav.removeClass("show").sidenav("close");
          $fabBtn.css("left", "10px");
        }
      });
    }

    // ===== Fallback GLOBAL para parsererror del LOGIN =====
    // Si algún include imprime espacios/BOM y jQuery falla al parsear,
    // intentamos parsear manualmente SOLO cuando el request es DAOLogin.php
    $(document).ajaxError(function (_e, jqXHR, settings, thrown) {
      try {
        // Solo aplicar a nuestro endpoint de login
        if (!settings || typeof settings.url !== "string") return;
        if (settings.url.indexOf("daos/DAOLogin.php") === -1) return;

        var txt = jqXHR && jqXHR.responseText ? jqXHR.responseText : "";
        if (!txt || typeof txt !== "string") return;

        var resp = JSON.parse(txt);
        if (resp && resp.success) {
          // Bienvenida y redirección
          var bienvenida = "Bienvenido al Sistema de Licorería Mamá Fina";
          if (typeof Swal !== "undefined") {
            Swal.fire({
              title: bienvenida,
              icon: "success",
              timer: 1100,
              showConfirmButton: false,
            }).then(function () {
              if (parseInt(resp.validado) === 0) {
                window.location.href =
                  "updatepass.php?token=" + encodeURIComponent(resp.token);
              } else {
                window.location.href = "index.php";
              }
            });
          } else {
            // Fallback sin SweetAlert
            if (parseInt(resp.validado) === 0) {
              window.location.href =
                "updatepass.php?token=" + encodeURIComponent(resp.token);
            } else {
              window.location.href = "index.php";
            }
          }
        }
      } catch (err) {
        // Si no es JSON válido, dejamos que el caller muestre su error
        // (por ejemplo, "Usuario no existe..." en login.js)
      }
    });
  });

  // ===== Helpers =====
  window.alertSimple = function (mensaje, icono) {
    if (typeof Swal === "undefined") return alert(mensaje);
    Swal.fire({
      title: mensaje,
      icon: icono || "info",
      timer: 1500,
      showConfirmButton: false,
    });
  };

  window.validarEntero = function (campo, mensaje, icon) {
    if (!/^(-?\d+)$/.test(campo)) {
      alertSimple(mensaje || "Solo números", icon || "warning");
      return 1;
    }
    return 0;
  };

  // Loader único (sin timer, sin duplicados)
  var _loaderAbierto = false;
  window.mostrarCargando = function () {
    if (typeof Swal === "undefined") return;
    if (_loaderAbierto) return;

    _loaderAbierto = true;
    Swal.fire({
      title: "Procesando...",
      allowOutsideClick: false,
      didOpen: function () {
        Swal.showLoading();
      },
      willClose: function () {
        _loaderAbierto = false;
      },
    });
  };
})(jQuery);
