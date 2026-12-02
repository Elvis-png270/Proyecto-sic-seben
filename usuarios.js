// el js de la tabla de usuarios (nomas la ve el admin)

const filas = document.getElementById("filas")

function cargar() {
  pedir("api/usuarios.php")
    .then(function (datos) {
      filas.innerHTML = ""
      datos.usuarios.forEach(function (u) {
        filas.appendChild(crearFila(u, Number(u.id) === datos.yo))
      })
    })
    .catch(function (error) {
      filas.innerHTML = '<tr><td colspan="6" class="text-center">' + seguro(error.message) + "</td></tr>"
    })
}

// cada fila de la tabla: un select pa cambiar el rol rapido, un boton pa editar todo y uno pa borrar
// a mi mismo me puedo editar el nombre y el correo, pero no quitarme lo admin ni borrarme
function crearFila(u, soyYo) {
  const fila = document.createElement("tr")
  const desactivado = soyYo ? " disabled" : ""
  fila.innerHTML =
    "<td>" + seguro(u.nombre) + (soyYo ? " <small>(tú)</small>" : "") + "</td>" +
    "<td>" + seguro(u.correo) + "</td>" +
    '<td><select class="form-select rol" aria-label="Rol de ' + seguro(u.nombre) + '"' + desactivado + ">" +
      '<option value="usuario"' + (u.rol === "usuario" ? " selected" : "") + ">usuario</option>" +
      '<option value="admin"' + (u.rol === "admin" ? " selected" : "") + ">admin</option>" +
    "</select></td>" +
    "<td>" + seguro(u.publicaciones) + "</td>" +
    "<td>" + seguro(u.fecha) + "</td>" +
    '<td class="text-nowrap">' +
      '<button type="button" class="boton-chico editar"><i class="fa-solid fa-pen"></i> Editar</button> ' +
      '<button type="button" class="boton-chico peligro borrar"' + desactivado + '><i class="fa-solid fa-trash"></i> Borrar</button>' +
    "</td>"

  // EDITAR todo: sale una ventanita de sweetalert con el nombre y el correo
  fila.querySelector(".editar").addEventListener("click", function () {
    editar(u)
  })

  if (!soyYo) {
    const select = fila.querySelector(".rol")
    // EDITAR rapido: cuando cambias el select se manda nomas el rol nuevo
    select.addEventListener("change", function () {
      pedir("api/usuarios.php?id=" + u.id, { method: "PUT", body: { rol: select.value } })
        .then(function (respuesta) {
          avisoBien(respuesta.mensaje)
          u.rol = select.value
        })
        .catch(function (error) {
          select.value = u.rol // si fallo lo regreso como estaba
          avisoMal(error)
        })
    })

    // BORRAR
    fila.querySelector(".borrar").addEventListener("click", function () {
      preguntar("Se va a borrar la cuenta de " + u.nombre + " y sus " + u.publicaciones + " publicaciones.").then(function (si) {
        if (!si) {
          return
        }
        pedir("api/usuarios.php?id=" + u.id, { method: "DELETE" })
          .then(function (respuesta) {
            avisoBien(respuesta.mensaje)
            cargar()
          })
          .catch(avisoMal)
      })
    })
  }
  return fila
}

// la ventanita pa editar nombre y correo
// preConfirm se ejecuta al darle Guardar: valida y manda, y si el php dice que no, enseña el error ahi mismo sin cerrar
function editar(u) {
  Swal.fire({
    title: "Editar usuario",
    html:
      '<label for="editar-nombre" class="form-label d-block text-start mt-2">Nombre</label>' +
      '<input id="editar-nombre" class="form-control" maxlength="40" value="' + seguro(u.nombre) + '">' +
      '<label for="editar-correo" class="form-label d-block text-start mt-3">Correo</label>' +
      '<input id="editar-correo" type="email" class="form-control" maxlength="120" value="' + seguro(u.correo) + '">',
    showCancelButton: true,
    confirmButtonText: "Guardar",
    cancelButtonText: "Cancelar",
    confirmButtonColor: "#237a30",
    cancelButtonColor: "#6b685e",
    focusConfirm: false,
    preConfirm: function () {
      const nombre = document.getElementById("editar-nombre").value.trim()
      const correoInput = document.getElementById("editar-correo")
      const correo = correoInput.value.trim()
      if (nombre.length < 3 || nombre.length > 40) {
        Swal.showValidationMessage("El nombre debe tener de 3 a 40 letras.")
        return false
      }
      if (!correoInput.checkValidity() || correo === "") {
        Swal.showValidationMessage("Escribe un correo válido.")
        return false
      }
      return pedir("api/usuarios.php?id=" + u.id, { method: "PUT", body: { nombre: nombre, correo: correo } })
        .catch(function (error) {
          Swal.showValidationMessage(error.message)
          return false
        })
    }
  }).then(function (resultado) {
    if (resultado.isConfirmed && resultado.value) {
      avisoBien(resultado.value.mensaje)
      cargar()
    }
  })
}

// CREAR: la ventanita pa hacer un usuario nuevo (aqui el admin si puede escoger el rol)
function crear() {
  Swal.fire({
    title: "Nuevo usuario",
    html:
      '<label for="nuevo-nombre" class="form-label d-block text-start mt-2">Nombre</label>' +
      '<input id="nuevo-nombre" class="form-control" maxlength="40">' +
      '<label for="nuevo-correo" class="form-label d-block text-start mt-3">Correo</label>' +
      '<input id="nuevo-correo" type="email" class="form-control" maxlength="120">' +
      '<label for="nuevo-clave" class="form-label d-block text-start mt-3">Contraseña</label>' +
      '<input id="nuevo-clave" type="password" class="form-control">' +
      '<label for="nuevo-rol" class="form-label d-block text-start mt-3">Rol</label>' +
      '<select id="nuevo-rol" class="form-select"><option value="usuario">usuario</option><option value="admin">admin</option></select>',
    showCancelButton: true,
    confirmButtonText: "Crear",
    cancelButtonText: "Cancelar",
    confirmButtonColor: "#237a30",
    cancelButtonColor: "#6b685e",
    focusConfirm: false,
    preConfirm: function () {
      const nombre = document.getElementById("nuevo-nombre").value.trim()
      const correoInput = document.getElementById("nuevo-correo")
      const correo = correoInput.value.trim()
      const clave = document.getElementById("nuevo-clave").value
      const rol = document.getElementById("nuevo-rol").value
      if (nombre.length < 3 || nombre.length > 40) {
        Swal.showValidationMessage("El nombre debe tener de 3 a 40 letras.")
        return false
      }
      if (!correoInput.checkValidity() || correo === "") {
        Swal.showValidationMessage("Escribe un correo válido.")
        return false
      }
      if (clave.length < 8) {
        Swal.showValidationMessage("La contraseña debe tener al menos 8 caracteres.")
        return false
      }
      return pedir("api/usuarios.php", { method: "POST", body: { nombre: nombre, correo: correo, clave: clave, rol: rol } })
        .catch(function (error) {
          Swal.showValidationMessage(error.message)
          return false
        })
    }
  }).then(function (resultado) {
    if (resultado.isConfirmed && resultado.value) {
      avisoBien(resultado.value.mensaje)
      cargar()
    }
  })
}

document.getElementById("boton-nuevo").addEventListener("click", crear)

cargar()
