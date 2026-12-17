
// FUNCIÓN PARA MOSTRAR MENSAJES DE ERROR

function mostrarError(campo, mensaje) {
    let elemento = document.querySelector("#error-" + campo);

    if (elemento) {
        elemento.textContent = mensaje;
    }
}


// FUNCIÓN PARA LIMPIAR LOS ERRORES ANTERIORES

function limpiarErrores() {
    let errores = document.querySelectorAll("#formulario-compra small");

    for (let i = 0; i < errores.length; i++) {
        errores[i].textContent = "";
    }
}


// FUNCIÓN PARA VALIDAR DNI Y NIE

function validarDniNie(documento) {

    documento = documento.toUpperCase().replace(/\s/g, "");

    let letras = "TRWAGMYFPDXBNJZSQVHLCKE";

    // Comprobar DNI
    if (/^[0-9]{8}[A-Z]$/.test(documento)) {

        let numero = parseInt(documento.substring(0, 8));
        let letraCorrecta = letras[numero % 23];

        return documento[8] === letraCorrecta;
    }

    // Comprobar NIE
    if (/^[XYZ][0-9]{7}[A-Z]$/.test(documento)) {

        let numeroInicial = documento[0];

        if (numeroInicial === "X") {
            numeroInicial = "0";
        } else if (numeroInicial === "Y") {
            numeroInicial = "1";
        } else {
            numeroInicial = "2";
        }

        let numero = parseInt(numeroInicial + documento.substring(1, 8));
        let letraCorrecta = letras[numero % 23];

        return documento[8] === letraCorrecta;
    }

    return false;
}


// FUNCIÓN PARA VALIDAR CÓDIGO POSTAL

function validarCodigoPostal(codigo) {
    return /^[0-9]{5}$/.test(codigo.trim());
}


// FUNCIÓN PARA VALIDAR TELÉFONO

function validarTelefono(telefono) {
    return /^[0-9]{9}$/.test(telefono.trim());
}


// FUNCIÓN PARA VALIDAR TARJETA

function validarTarjeta(tarjeta) {

    // Eliminar espacios y guiones
    tarjeta = tarjeta.replace(/[\s-]/g, "");

    // Comprobar que contiene entre 13 y 19 números
    if (!/^[0-9]{13,19}$/.test(tarjeta)) {
        return false;
    }

    let suma = 0;
    let alternar = false;

    // Aplicar el algoritmo de Luhn
    for (let i = tarjeta.length - 1; i >= 0; i--) {

        let numero = parseInt(tarjeta[i]);

        if (alternar) {

            numero = numero * 2;

            if (numero > 9) {
                numero = numero - 9;
            }
        }

        suma = suma + numero;
        alternar = !alternar;
    }

    return suma % 10 === 0;
}


// FUNCIÓN PARA VALIDAR FECHA DE CADUCIDAD

function validarCaducidad(fecha) {

    // Comprobar formato MM/AA
    if (!/^(0[1-9]|1[0-2])\/[0-9]{2}$/.test(fecha)) {
        return false;
    }

    let partes = fecha.split("/");

    let mes = parseInt(partes[0]);
    let anio = 2000 + parseInt(partes[1]);

    let hoy = new Date();

    let mesActual = hoy.getMonth() + 1;
    let anioActual = hoy.getFullYear();

    // Comprobar si la fecha está caducada
    if (anio < anioActual ||
        (anio === anioActual && mes < mesActual)) {

        return false;
    }

    return true;
}


// FUNCIÓN PARA VALIDAR CVV

function validarCVV(cvv) {
    return /^[0-9]{3,4}$/.test(cvv.trim());
}


// EVENTO PARA VALIDAR EL FORMULARIO

// EVENTO PARA VALIDAR Y PROCESAR EL FORMULARIO

let formulario = document.querySelector("#formulario-compra");

if (formulario) {

    formulario.addEventListener("submit", function(event) {

        // Evitar que el formulario se envíe automáticamente
        event.preventDefault();

        // Limpiar errores anteriores
        limpiarErrores();


        // PRIMERA COMPROBACIÓN: CARRITO VACÍO

        if (carrito.length === 0) {

            alert("No puedes realizar una compra porque el carrito está vacío.");

            return;
        }


        let formularioValido = true;


        // RECOGER LOS VALORES DEL FORMULARIO

        let nombre = document.querySelector("#nombre").value.trim();
        let dni = document.querySelector("#dni").value;
        let direccion = document.querySelector("#direccion").value.trim();
        let codigoPostal = document.querySelector("#codigo-postal").value;
        let telefono = document.querySelector("#telefono").value;
        let tarjeta = document.querySelector("#tarjeta").value;
        let caducidad = document.querySelector("#caducidad").value.trim();
        let cvv = document.querySelector("#cvv").value;


        // VALIDAR NOMBRE

        if (nombre === "") {
            mostrarError("nombre", "Introduce tu nombre y apellidos.");
            formularioValido = false;
        }


        // VALIDAR DNI / NIE

        if (!validarDniNie(dni)) {
            mostrarError("dni", "El DNI/NIE introducido no es válido.");
            formularioValido = false;
        }


        // VALIDAR DIRECCIÓN

        if (direccion === "") {
            mostrarError("direccion", "Introduce tu dirección.");
            formularioValido = false;
        }


        // VALIDAR CÓDIGO POSTAL

        if (!validarCodigoPostal(codigoPostal)) {
            mostrarError("codigo-postal", "El código postal debe tener 5 dígitos.");
            formularioValido = false;
        }


        // VALIDAR TELÉFONO

        if (!validarTelefono(telefono)) {
            mostrarError("telefono", "El teléfono debe tener 9 dígitos.");
            formularioValido = false;
        }


        // VALIDAR TARJETA

        if (!validarTarjeta(tarjeta)) {
            mostrarError("tarjeta", "El número de tarjeta no es válido.");
            formularioValido = false;
        }


        // VALIDAR CADUCIDAD

        if (!validarCaducidad(caducidad)) {
            mostrarError("caducidad", "La fecha de caducidad no es válida o está caducada.");
            formularioValido = false;
        }


        // VALIDAR CVV

        if (!validarCVV(cvv)) {
            mostrarError("cvv", "El CVV debe tener 3 o 4 dígitos.");
            formularioValido = false;
        }


        // SI HAY ERRORES, DETENER EL PROCESO

        if (!formularioValido) {
            return;
        }


        // GUARDAR UNA COPIA DEL PEDIDO ANTES DE VACIAR EL CARRITO

        let pedido = [];

        for (let i = 0; i < carrito.length; i++) {

            pedido.push({
                nombre: carrito[i].nombre,
                precio: carrito[i].precio,
                cantidad: carrito[i].cantidad
            });

        }


        // CALCULAR EL TOTAL

        let totalCompra = 0;

        for (let i = 0; i < pedido.length; i++) {

            totalCompra += pedido[i].precio * pedido[i].cantidad;

        }


        // GENERAR UN NÚMERO DE PEDIDO FICTICIO

        let numeroPedido = "PED-" + Date.now().toString().slice(-8);


        // SIMULAR EL PROCESAMIENTO DEL PAGO

        let boton = formulario.querySelector("button[type='submit']");

        boton.disabled = true;
        boton.textContent = "Procesando compra...";


        // ESPERAR 2 SEGUNDOS PARA SIMULAR EL PROCESO

        setTimeout(function() {


            // MOSTRAR EL NÚMERO DE PEDIDO

            document.querySelector("#numero-pedido").textContent = numeroPedido;


            // MOSTRAR LOS PRODUCTOS COMPRADOS

            let resumenFinal = document.querySelector("#resumen-compra-final");

            resumenFinal.innerHTML = "";

            for (let i = 0; i < pedido.length; i++) {

                let producto = pedido[i];

                let subtotal = producto.precio * producto.cantidad;

                let elemento = document.createElement("p");

                elemento.textContent =
                    producto.nombre + " x " +
                    producto.cantidad + " = " +
                    subtotal.toFixed(2) + " €";

                resumenFinal.appendChild(elemento);

            }


            // MOSTRAR EL TOTAL

            document.querySelector("#total-compra-final").textContent =
                totalCompra.toFixed(2) + " €";


            // VACIAR EL CARRITO

            carrito.length = 0;

            mostrarCarrito();


            // LIMPIAR EL FORMULARIO

            formulario.reset();


            // OCULTAR EL CHECKOUT

            document.querySelector("#checkout").style.display = "none";


            // MOSTRAR LA CONFIRMACIÓN

            document.querySelector("#compra-completada").style.display = "block";


        }, 2000);

    });

}