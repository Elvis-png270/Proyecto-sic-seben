// el js del login y del registro (los dos usan el mismo formulario con id form-cuenta)

const formCuenta = document.getElementById("form-cuenta")
// el data-tipo dice si es "login" o "registro"
const tipo = formCuenta.dataset.tipo

formCuenta.addEventListener("submit", function (evento) {
  // que no se recargue la pagina, lo mando yo con fetch
  evento.preventDefault()

  // en el registro reviso que las dos contraseñas sean iguales
  const clave2 = document.getElementById("clave2")
  if (clave2) {
    if (clave2.value !== document.getElementById("clave").value) {
      clave2.setCustomValidity("diferentes")
    } else {
      clave2.setCustomValidity("")
    }
  }

  // pinto cada campo de rojo o verde con las clases de bootstrap
  const campos = formCuenta.querySelectorAll("input")
  campos.forEach(function (campo) {
    campo.classList.toggle("is-invalid", !campo.checkValidity())
    campo.classList.toggle("is-valid", campo.checkValidity())
  })
  if (!formCuenta.checkValidity()) {
    Swal.fire({ icon: "warning", title: "Te faltó algo", text: "Revisa los campos en rojo.", confirmButtonColor: "#b84a00" })
    return
  }

  // junto los datos que se mandan
  const datos = {
    correo: document.getElementById("correo").value.trim(),
    clave: document.getElementById("clave").value
  }
  if (tipo === "registro") {
    datos.nombre = document.getElementById("nombre").value.trim()
  }

  const boton = formCuenta.querySelector("button[type=submit]")
  boton.disabled = true

  pedir("api/" + tipo + ".php", { method: "POST", body: datos })
    .then(function (respuesta) {
      return Swal.fire({
        icon: "success",
        title: "¡Bienvenido, " + respuesta.usuario.nombre + "!",
        text: "Entrando al panel...",
        timer: 1300,
        showConfirmButton: false
      })
    })
    .then(function () {
      window.location.href = "panel.php"
    })
    .catch(function (error) {
      avisoMal(error)
      boton.disabled = false
    })
})
