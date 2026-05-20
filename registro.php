<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro de Usuarios</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;600;700;900&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Figtree', sans-serif; background-color: #0f172a; }
        .form-card { background: #ffffff; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5); }
        .scroll-hidden::-webkit-scrollbar { height: 0px; background: transparent; }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4 antialiased">

    <div id="card-principal" class="form-card w-full max-w-md rounded-[2rem] overflow-hidden transition-all duration-300">
        
        <div id="error-toast" class="hidden bg-red-50 border-b-4 border-red-500 p-5 flex items-center gap-3 animate-in slide-in-from-top duration-300">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-red-600 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
            <span id="error-text" class="text-red-700 font-800 text-sm uppercase leading-tight"></span>
        </div>

        <div id="contenedor-formulario" class="p-8 md:p-10">
            <header class="mb-8 text-center">
                <h1 class="text-3xl font-900 text-slate-900 tracking-tight">
                    Nuevo <span class="text-blue-600">Usuario</span>
                </h1>
                <p class="text-slate-500 mt-2 font-600">Ingresa los datos de acceso.</p>
            </header>
            
            <form id="formRegistro" class="space-y-6">
                <div>
                    <label class="block text-xs font-800 text-slate-500 uppercase tracking-widest mb-2 ml-1">Email</label>
                    <input type="email" name="ema" required
                        class="w-full px-5 py-4 text-lg font-600 text-slate-900 bg-slate-50 border-2 border-slate-200 rounded-2xl focus:border-blue-600 focus:bg-white outline-none transition-all placeholder:text-slate-300"
                        placeholder="correo@ejemplo.com">
                </div>

                <div>
                    <label class="block text-xs font-800 text-slate-500 uppercase tracking-widest mb-2 ml-1">Nombre</label>
                    <input type="text" name="nom" required
                        class="w-full px-5 py-4 text-lg font-600 text-slate-900 bg-slate-50 border-2 border-slate-200 rounded-2xl focus:border-blue-600 focus:bg-white outline-none transition-all placeholder:text-slate-300"
                        placeholder="Juan Pérez">
                </div>

                <button type="submit" id="btnEnviar"
                    class="w-full bg-blue-600 hover:bg-blue-700 text-white text-lg font-800 py-4 rounded-2xl transition-all shadow-lg shadow-blue-600/20 active:scale-95 uppercase tracking-widest">
                    Registrar
                </button>
            </form>
        </div>

        <div id="pantalla-exito" class="hidden p-8 md:p-10 text-center animate-in zoom-in duration-300">
            <div class="w-20 h-20 bg-green-500 text-white rounded-3xl flex items-center justify-center mx-auto mb-6 shadow-xl">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="4" d="M5 13l4 4L19 7" />
                </svg>
            </div>
            <h2 class="text-3xl font-900 text-slate-900 mb-2">¡Éxito!</h2>
            <p class="text-slate-500 font-600 mb-8">Cuenta creada correctamente.</p>
            
            <div class="bg-slate-900 p-6 rounded-2xl mb-8">
                <p class="text-blue-400 text-[10px] font-800 uppercase tracking-widest mb-3 text-left">Contraseña generada</p>
                <div class="overflow-x-auto scroll-hidden mb-4">
                    <code id="passGenerada" class="text-xl font-bold text-white tracking-widest whitespace-nowrap"></code>
                </div>
                <button id="btnCopiar" onclick="copiarPass()" class="w-full py-3 bg-blue-600 text-white rounded-xl font-800 transition-all text-xs uppercase tracking-widest flex items-center justify-center gap-2">
                    <span id="textCopiar">Copiar contraseña</span>
                </button>
            </div>

            <button onclick="location.reload()" class="font-800 text-slate-400 hover:text-blue-600 transition-colors uppercase tracking-widest text-xs">
                ← Nuevo Registro
            </button>
        </div>
    </div>

    <script>
        const form = document.getElementById('formRegistro');
        const btn = document.getElementById('btnEnviar');
        const errorToast = document.getElementById('error-toast');
        const errorText = document.getElementById('error-text');
        const pantallaExito = document.getElementById('pantalla-exito');
        const pantallaForm = document.getElementById('contenedor-formulario');
        const passText = document.getElementById('passGenerada');

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            btn.disabled = true;
            btn.innerText = 'CARGANDO...';
            errorToast.classList.add('hidden');

            const formData = new FormData(form);

            try {
                const response = await fetch('guarda_usuarios.php', { method: 'POST', body: formData });
                const text = await response.text();

                if (text.startsWith("SUCCESS|")) {
                    const pass = text.split('|')[1];
                    passText.innerText = pass;
                    pantallaForm.classList.add('hidden');
                    errorToast.classList.add('hidden'); // Por si estaba abierto
                    pantallaExito.classList.remove('hidden');
                } else {
                    errorText.innerText = text;
                    errorToast.classList.remove('hidden');
                }
            } catch (err) {
                errorText.innerText = "ERROR DE CONEXIÓN";
                errorToast.classList.remove('hidden');
            } finally {
                btn.disabled = false;
                btn.innerText = 'Registrar';
            }
        });

        function copiarPass() {
            const pass = passText.innerText;
            const btnCopiar = document.getElementById('btnCopiar');
            const textCopiar = document.getElementById('textCopiar');
            
            navigator.clipboard.writeText(pass).then(() => {
                textCopiar.innerText = '¡COPIADO!';
                btnCopiar.classList.replace('bg-blue-600', 'bg-green-600');
                setTimeout(() => {
                    textCopiar.innerText = 'Copiar contraseña';
                    btnCopiar.classList.replace('bg-green-600', 'bg-blue-600');
                }, 2000);
            });
        }
    </script>
</body>
</html>