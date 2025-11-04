// login.js
$(document).ready(function () {
  // Materialize
  if (typeof M !== "undefined") {
    M.updateTextFields();
    $('.modal').modal();
    $('.tooltipped').tooltip();
    $('select').formSelect();
  }

  const API_URL = "daos/DAOLogin.php";

  const passwordPattern = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/;
  const emailRegex = /^[a-zA-Z0-9._+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;

  function validarCorreo(correo) {
    return emailRegex.test((correo || "").trim());
  }

  function toggleSubmitButton() {
    const p1 = $("#password").val() || "";
    const p2 = $("#password2").val() || "";
    const ok = passwordPattern.test(p1) && p1 === p2 && p1 !== "";
    $(".btnUpdate").prop("disabled", !ok);
  }

  // Al cargar, asegurar estado del botón
  toggleSubmitButton();

  // ====== Validación en vivo de contraseña ======
  $(document).on("input", "#password", function () {
    const p1 = $(this).val() || "";
    $("#passwordHelp")
      .text(passwordPattern.test(p1)
        ? "Contraseña segura"
        : "Mínimo 8 caracteres, una mayúscula, un número y un carácter especial")
      .css("color", passwordPattern.test(p1) ? "green" : "red");

    const p2 = $("#password2").val() || "";
    if (p2.length) {
      $("#matchHelp")
        .text(p1 === p2 ? "Las contraseñas coinciden" : "Las contraseñas no coinciden")
        .css("color", p1 === p2 ? "green" : "red");
    } else {
      $("#matchHelp").text("");
    }
    toggleSubmitButton();
  });

  $(document).on("input", "#password2", function () {
    const p1 = $("#password").val() || "";
    const p2 = $(this).val() || "";
    $("#matchHelp")
      .text(p1 && p1 === p2 ? "Las contraseñas coinciden" : (p2 ? "Las contraseñas no coinciden" : ""))
      .css("color", p1 && p1 === p2 ? "green" : "red");
    toggleSubmitButton();
  });

  // ====== Cambio de contraseña (definitivo) ======
  $(document).on("click", ".btnUpdate", function (e) {
    e.preventDefault();

    const id_usuario = ($("#id_usuario").val() || "").trim(); // encriptado
    const password   = ($("#password").val() || "").trim();
    const password2  = ($("#password2").val() || "").trim();

    if (!id_usuario) {
      Swal.fire({ title: "Token inválido", icon: "error", timer: 1500, showConfirmButton: false });
      return;
    }
    if (!passwordPattern.test(password) || password !== password2) {
      Swal.fire({ title: "Contraseña inválida", icon: "info", timer: 1500, showConfirmButton: false });
      return;
    }

    const $btn = $(this).prop("disabled", true);
    mostrarCargando();

    $.ajax({
      url: API_URL,
      type: "POST",
      dataType: "json",
      data: {
        id_usuario,
        password,
        change_password: "simon_cambialo"
      }
    })
    .done(function (response) {
      Swal.close();
      Swal.fire({
        title: response.message || (response.success ? "Éxito" : "Error"),
        icon: response.success ? "success" : "error",
        timer: 1500, showConfirmButton: false
      }).then(() => {
        if (response.success) window.location.href = "index.php";
      });
    })
    .fail(function () {
      Swal.close();
      Swal.fire({ title: "Error en el servidor", icon: "error", timer: 1500, showConfirmButton: false });
    })
    .always(function () {
      $btn.prop("disabled", false);
    });
  });

  // ====== Solicitar contraseña temporal por correo ======
  $(document).on("click", ".btnsolicitarpass", function (e) {
    e.preventDefault();

    const email = ($("#email").val() || "").trim();
    if (!validarCorreo(email)) {
      Swal.fire({ title: "Ingrese un correo válido", icon: "info", timer: 1500, showConfirmButton: false });
      return;
    }

    const $btn = $(this).prop("disabled", true);
    mostrarCargando();

    $.ajax({
      url: API_URL,
      type: "POST",
      dataType: "json",
      data: { email, solicitud_pass: "simon_para_recuperar" }
    })
    .done(function (response) {
      Swal.close();
      Swal.fire({
        title: response.message || (response.success ? "Correo enviado" : "No se pudo enviar"),
        icon: response.success ? "success" : "error",
        timer: 2500, showConfirmButton: false
      }).then(() => {
        if (response.success) window.location.href = "login.php";
      });
    })
    .fail(function () {
      Swal.close();
      Swal.fire({
        title: "El usuario no existe o no es válido",
        text: "Verifica el email ingresado o el estado del usuario.",
        icon: "error", timer: 1800, showConfirmButton: false
      });
    })
    .always(function () {
      $btn.prop("disabled", false);
    });
  });

  // ====== Login ======
  $(".btnLogin").on("click", function (e) {
    e.preventDefault();

    const email = ($("#idemail").val() || "").trim();
    const password = ($("#idpass").val() || "").trim();

    if (!email || !password) {
      Swal.fire({ title: "Complete sus credenciales", icon: "info", timer: 1200, showConfirmButton: false });
      return;
    }

    const $btn = $(this).prop("disabled", true);
    mostrarCargando();

    $.ajax({
      url: API_URL,
      type: "POST",
      dataType: "json",
      data: { email, password, baccion: "login" }
    })
    .done(function (response) {
      Swal.close();
      Swal.fire({
        title: response.message || (response.success ? "Bienvenido" : "Credenciales inválidas"),
        icon: response.success ? "success" : "error",
        timer: 3500, showConfirmButton: false
      }).then(() => {
        if (response.success) {
          if (parseInt(response.validado) === 0) {
            window.location.href = "updatepass.php?token=" + encodeURIComponent(response.token);
          } else {
            window.location.href = "index.php";
          }
        }
      });
    })
    .fail(function () {
      Swal.close();
      Swal.fire({ title: "Usuario no existe o no es válido", icon: "error", timer: 1500, showConfirmButton: false });
    })
    .always(function () {
      $btn.prop("disabled", false);
    });
  });
});
