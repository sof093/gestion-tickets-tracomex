@extends('components.layouts.user')

@section('title', 'Nuevo Ticket - Grupo TRACOMEX')

@section('content')
<div class="flex flex-col w-full pb-6" x-data="ticketForm()">

    <!-- Encabezado -->
    <div class="mb-6 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-slate-800 tracking-tight">Levantar nuevo Ticket de soporte técnico</h1>
            <p class="text-sm text-slate-500 mt-1">Reporte de incidencias en equipos de cómputo.</p>
        </div>
        <div class="bg-primary/10 text-primary px-4 py-2 rounded-lg border border-primary/20 text-xs font-bold">
            Folio Preliminar: TK-{{ date('Y') }}-XXX
        </div>
    </div>

    <!-- Errores de validación (se conservan los datos capturados con old()) -->
    @if($errors->any())
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 flex gap-2">
            <span class="material-symbols-outlined text-[20px]">error</span>
            <ul class="list-disc pl-4 space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Formulario -->
    <form action="{{ route('user.tickets.store') }}" method="POST" x-ref="form" @submit.prevent="enviar()"
          class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 flex flex-col gap-6">
        @csrf

        <!-- Bloque 1: Datos de la Incidencia -->
        <div>
            <h3 class="text-sm font-bold text-slate-800 border-b border-slate-100 pb-2 mb-4 flex items-center gap-2">
                <span class="material-symbols-outlined text-primary text-[18px]">info</span>
                Datos de la Incidencia
            </h3>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Patio -->
                <div class="flex flex-col gap-1.5">
                    <label class="text-xs font-bold text-slate-700">Patio de Operación *</label>
                    <select name="id_patio" x-model="patio" required @focus="refrescar()" @mousedown="refrescar()"
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-primary/20">
                        <option value="">Selecciona...</option>
                        <template x-for="p in patiosActivos" :key="p.id">
                            <option :value="p.id" :selected="p.id == patio" x-text="`${p.nombre} (${p.ciudad})`"></option>
                        </template>
                    </select>
                    <p class="text-[10px] text-slate-400">Si estás en otro patio, cámbialo aquí.</p>
                </div>

                <!-- Departamento (Solo lectura) -->
                <div class="flex flex-col gap-1.5">
                    <label class="text-xs font-bold text-slate-700">Departamento (Asignado)</label>
                    <input type="text" value="{{ $usuario->departamento->nombre ?? 'Sin departamento' }}" disabled class="w-full px-3 py-2 bg-slate-100 border border-slate-200 rounded-lg text-sm text-slate-500 cursor-not-allowed">
                </div>
            </div>
        </div>

        <!-- Bloque 2: Clasificación del Problema -->
        <div>
            <h3 class="text-sm font-bold text-slate-800 border-b border-slate-100 pb-2 mb-4 flex items-center gap-2">
                <span class="material-symbols-outlined text-primary text-[18px]">category</span>
                Clasificación del Equipo / Servicio
                <!-- Indicador discreto de sincronización con el catálogo -->
                <span class="ml-auto flex items-center gap-1 text-[10px] font-normal text-slate-400">
                    <span class="material-symbols-outlined text-[14px]" :class="cargando ? 'animate-spin text-primary' : ''">sync</span>
                    <span x-text="cargando ? 'Actualizando opciones...' : 'Opciones actualizadas automáticamente'"></span>
                </span>
            </h3>

            <!-- Aviso cuando el administrador eliminó algo que estaba seleccionado -->
            <div x-show="aviso" x-cloak x-transition
                 class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800 flex items-start gap-2">
                <span class="material-symbols-outlined text-[18px]">warning</span>
                <span class="flex-1" x-text="aviso"></span>
                <button type="button" @click="aviso = ''" class="text-amber-700 hover:text-amber-900">
                    <span class="material-symbols-outlined text-[16px]">close</span>
                </button>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <!-- Categoría -->
                <div class="flex flex-col gap-1.5">
                    <label class="text-xs font-bold text-slate-700">Categoría *</label>
                    <select name="id_categoria" x-model="cat" required
                            @focus="refrescar()" @mousedown="refrescar()" @change="sub = ''; falla = ''; if (!usaMarca) marca = ''"
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-primary/20">
                        <option value="">Selecciona...</option>
                        <template x-for="c in catalogo.categorias" :key="c.id">
                            <option :value="c.id" :selected="c.id == cat" :disabled="!tieneFallas(c)"
                                    x-text="tieneFallas(c) ? c.nombre : `${c.nombre} (sin opciones disponibles)`"></option>
                        </template>
                    </select>
                </div>

                <!-- Subcategoría -->
                <div class="flex flex-col gap-1.5">
                    <label class="text-xs font-bold text-slate-700">Subcategoría *</label>
                    <select name="id_subcat" x-model="sub" required :disabled="!cat"
                            @focus="refrescar()" @mousedown="refrescar()" @change="falla = ''"
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-primary/20 disabled:opacity-60 disabled:cursor-not-allowed">
                        <option value="" x-text="cat ? 'Selecciona...' : 'Primero elige una categoría'"></option>
                        <template x-for="s in subcategorias" :key="s.id">
                            <option :value="s.id" :selected="s.id == sub" :disabled="s.fallas.length === 0"
                                    x-text="s.fallas.length ? s.nombre : `${s.nombre} (sin fallas registradas)`"></option>
                        </template>
                    </select>
                </div>

                <!-- Falla -->
                <div class="flex flex-col gap-1.5">
                    <label class="text-xs font-bold text-slate-700">Falla / Síntoma *</label>
                    <select name="id_falla" x-model="falla" required :disabled="!sub"
                            @focus="refrescar()" @mousedown="refrescar()"
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-primary/20 disabled:opacity-60 disabled:cursor-not-allowed">
                        <option value="" x-text="sub ? 'Selecciona...' : 'Primero elige una subcategoría'"></option>
                        <template x-for="f in fallas" :key="f.id">
                            <option :value="f.id" :selected="f.id == falla" x-text="f.nombre"></option>
                        </template>
                    </select>
                </div>
            </div>

            <!-- Marca (solo para categorías de equipos físicos: Hardware, Impresión, Telefonía) -->
            <div x-show="usaMarca" x-cloak x-transition class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
                <div class="flex flex-col gap-1.5">
                    <label class="text-xs font-bold text-slate-700">Marca (Opcional)</label>
                    <select name="id_marca" x-model="marca" :disabled="!usaMarca"
                            @focus="refrescar()" @mousedown="refrescar()"
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-primary/20">
                        <option value="">Selecciona una marca...</option>
                        <template x-for="m in catalogo.marcas" :key="m.id">
                            <option :value="m.id" :selected="m.id == marca" x-text="m.nombre"></option>
                        </template>
                    </select>
                </div>
            </div>
        </div>

        <!-- Bloque 3: Descripción -->
        <div>
            <h3 class="text-sm font-bold text-slate-800 border-b border-slate-100 pb-2 mb-4 flex items-center gap-2">
                <span class="material-symbols-outlined text-primary text-[18px]">description</span>
                Descripción detallada de la falla o problema
            </h3>
            <textarea name="descripcion" x-model="descripcion" rows="5" required maxlength="500" placeholder="Describe la falla indicando el número de serie o económico del equipo (ej. Zebra TC57 #E-104), la rampa o madrina donde ocurrió el incidente, y cualquier detalle adicional relevante..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-primary/20 resize-none"></textarea>
            <!-- Contador de caracteres -->
            <p class="mt-1 text-right text-[11px]"
               :class="descripcion.length >= 500 ? 'text-red-600 font-bold' : (descripcion.length >= 450 ? 'text-amber-600 font-semibold' : 'text-slate-400')"
               x-text="`${descripcion.length} / 500 caracteres`"></p>
        </div>

        <!-- Botones -->
        <div class="flex justify-end gap-3 pt-4 border-t border-slate-100">
            <a href="{{ route('user.dashboard') }}" class="px-5 py-2.5 rounded-lg text-slate-600 hover:bg-slate-100 font-medium text-sm transition-colors">Cancelar</a>
            <button type="submit" :disabled="enviando" class="bg-primary hover:bg-blue-700 text-white px-6 py-2.5 rounded-lg font-semibold text-sm shadow-md flex items-center gap-2 transition-colors disabled:opacity-70 disabled:cursor-wait">
                <span class="material-symbols-outlined text-[18px]" :class="enviando ? 'animate-spin' : ''" x-text="enviando ? 'progress_activity' : 'send'">send</span>
                <span x-text="enviando ? 'Verificando...' : 'Enviar Ticket'">Enviar Ticket</span>
            </button>
        </div>
    </form>
</div>

<script>
    function ticketForm() {
        return {
            // Datos iniciales (los mismos que devuelve la ruta catalogos.ticket)
            catalogo: @json($catalogo),
            urlCatalogo: @json(route('catalogos.ticket')),

            // Selecciones (old() las conserva si falla la validación)
            patio: @js((string) old('id_patio', $usuario->id_patio_descripcion)),
            cat: @js((string) old('id_categoria', '')),
            sub: @js((string) old('id_subcat', '')),
            falla: @js((string) old('id_falla', '')),
            marca: @js((string) old('id_marca', '')),
            descripcion: @js(old('descripcion', '')),

            cargando: false,
            enviando: false,
            aviso: '',
            ultimaConsulta: Date.now(),
            peticion: null,

            init() {
                this.validarSelecciones(false);
                // Al volver a la pestaña (p. ej. el admin editó catálogos en otra) se actualiza
                document.addEventListener('visibilitychange', () => {
                    if (document.visibilityState === 'visible') this.refrescar();
                });
            },

            // ---------- Listas derivadas ----------
            get patiosActivos() { return this.catalogo.patios.filter(p => p.activo); },
            get categoriaActual() { return this.catalogo.categorias.find(c => c.id == this.cat) || null; },
            get subcategorias() { return this.categoriaActual ? this.categoriaActual.subcategorias : []; },
            get subcatActual() { return this.subcategorias.find(s => s.id == this.sub) || null; },
            get fallas() { return this.subcatActual ? this.subcatActual.fallas : []; },
            get usaMarca() { return !!(this.categoriaActual && this.categoriaActual.usa_marca); },
            tieneFallas(c) { return c.subcategorias.some(s => s.fallas.length > 0); },

            // ---------- Consulta al servidor ----------
            // forzar = true ignora el límite de 10 s (se usa antes de enviar).
            // Devuelve { ok, quitados }: ok = false si no se pudo consultar el servidor.
            refrescar(forzar = false) {
                if (this.peticion) return this.peticion;
                if (!forzar && Date.now() - this.ultimaConsulta < 10000) return Promise.resolve({ ok: true, quitados: [] });

                this.cargando = true;
                this.peticion = fetch(this.urlCatalogo, {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        cache: 'no-store',
                    })
                    .then(r => r.ok ? r.json() : Promise.reject(r.status))
                    .then(datos => {
                        this.catalogo = datos;
                        this.ultimaConsulta = Date.now();
                        return { ok: true, quitados: this.validarSelecciones(true) };
                    })
                    // Sin conexión o sesión vencida: se conservan las opciones actuales
                    .catch(() => ({ ok: false, quitados: [] }))
                    .finally(() => { this.cargando = false; this.peticion = null; });

                return this.peticion;
            },

            // Limpia las selecciones que ya no existen en el catálogo y devuelve qué se quitó
            validarSelecciones(avisar) {
                const quitados = [];

                if (this.patio && !this.patiosActivos.some(p => p.id == this.patio)) {
                    this.patio = ''; quitados.push('el patio');
                }
                // Categoría eliminada o que se quedó sin fallas disponibles
                if (this.cat && (!this.categoriaActual || !this.tieneFallas(this.categoriaActual))) {
                    this.cat = ''; this.sub = ''; this.falla = ''; quitados.push('la categoría');
                }
                // Subcategoría eliminada, movida de categoría o sin fallas
                if (this.sub && (!this.subcatActual || this.subcatActual.fallas.length === 0)) {
                    this.sub = ''; this.falla = ''; quitados.push('la subcategoría');
                }
                if (this.falla && !this.fallas.some(f => f.id == this.falla)) {
                    this.falla = ''; quitados.push('la falla');
                }
                if (this.marca && (!this.usaMarca || !this.catalogo.marcas.some(m => m.id == this.marca))) {
                    if (this.usaMarca) quitados.push('la marca');
                    this.marca = '';
                }

                if (avisar && quitados.length) {
                    this.aviso = `El administrador actualizó el catálogo: ${quitados.join(', ')} que habías seleccionado ya no está disponible. Elige una nueva opción.`;
                }
                return quitados;
            },

            // ---------- Envío: se verifica el catálogo justo antes ----------
            async enviar() {
                if (this.enviando) return;
                this.enviando = true;

                // Si ya había una consulta en curso, se espera y se vuelve a consultar
                if (this.peticion) await this.peticion;
                const { quitados } = await this.refrescar(true);

                if (quitados.length) {
                    this.enviando = false;
                    Swal.fire({
                        icon: 'warning',
                        title: 'El catálogo cambió',
                        text: `${quitados.join(', ').replace(/^./, l => l.toUpperCase())} que seleccionaste ya no está disponible. Revisa el formulario antes de enviar.`,
                        confirmButtonColor: '#0059bb',
                        confirmButtonText: 'Entendido',
                    });
                    return;
                }

                // Envío normal del formulario (el servidor vuelve a validar todo)
                this.$refs.form.submit();
            },
        }
    }
</script>
@endsection
