<script setup>
import { ref, watch } from 'vue'
import GuestLayout from '../layouts/GuestLayout.vue'
import RecetaPortada from '../components/RecetaPortada.vue'
import { TailwindPagination } from 'laravel-vue-pagination'
import Buscador from '../components/Buscador.vue'
import { FwbSpinner } from 'flowbite-vue'
import { useRecetasPublicas } from '../composables/useQueries.js'
import { useRoute, useRouter } from 'vue-router'

const route = useRoute()
const router = useRouter()

// La página y la búsqueda se leen de la URL (?page=4&buscar=sopa),
// así al volver desde una receta se recupera donde estabas
const page = ref(Number(route.query.page) || 1)
const buscarDebounced = ref(typeof route.query.buscar === 'string' ? route.query.buscar : '')
const buscar = ref(buscarDebounced.value) // el buscador empieza con la búsqueda de la URL

let debounceTimer = null

const { data: recetas, isFetching, isError } = useRecetasPublicas(page, buscarDebounced)
watch(buscar, (nuevoValor) => {
  clearTimeout(debounceTimer)
  debounceTimer = setTimeout(() => {
    buscarDebounced.value = nuevoValor.trim()
    page.value = 1 // una búsqueda nueva empieza en la primera página
  }, 500)
})

// cuando cambian la página o la búsqueda, se escriben en la URL
watch([page, buscarDebounced], ([nuevaPagina, nuevaBusqueda]) => {
  router.replace({
    query: {
      page: nuevaPagina > 1 ? nuevaPagina : undefined,
      buscar: nuevaBusqueda || undefined,
    },
  })
})

const cambiarPagina = (nueva) => {
  page.value = nueva
}
</script>

<template>
  <GuestLayout>
    <div
      class="relative flex flex-col min-h-screen bg-papel selection:bg-crema selection:text-antracita"
    >
      <!-- HERO -->
      <section class="w-full -mx-4 sm:-mx-6 lg:-mx-8 px-4 sm:px-6 lg:px-8 py-12 md:py-16">
        <div class="max-w-7xl mx-auto flex flex-wrap gap-10 md:gap-14 items-center">
          <div
            class="flex-1 min-w-70 relative flex items-center justify-center min-h-70 md:min-h-95 pl-8 pr-3 sm:pl-10 sm:pr-4"
          >
            <div
              class="absolute inset-0 m-auto w-[90%] h-[90%] bg-papel shadow-[0_20px_45px_rgba(0,0,0,0.6)]"
              style="transform: rotate(4deg) translate(18px, 16px)"
            ></div>
            <div
              class="relative w-[95%] aspect-square shadow-xl overflow-hidden"
              style="transform: rotate(-2deg)"
            >
              <img
                src="/img/platos_en_mesa.jpg"
                alt="Mesa de recetas de temporada"
                class="w-full h-full object-cover"
              />
            </div>
          </div>
          <div class="flex-1 min-w-70 max-w-xl">
            <span
              class="inline-block text-terracota font-principal font-semibold text-sm tracking-widest uppercase mb-4"
              >Recetario</span
            >
            <h1 class="font-titulares text-4xl md:text-5xl leading-tight text-antracita mb-5">
              Recetas para compartir
            </h1>
            <p class="text-antracita/80 font-principal text-lg mb-8 max-w-md">
              Una colección de platos con ingredientes honestos, pasos claros y fotografías que
              huelen a casa.
            </p>
            <Buscador v-model="buscar" />
          </div>
        </div>
      </section>

      <!-- RECETAS -->
      <section class="w-full max-w-7xl mx-auto pb-16">
        <h2 class="font-titulares text-2xl md:text-3xl text-antracita mb-6">Recetas destacadas</h2>

        <template v-if="isFetching">
          <div class="flex justify-center mb-8">
            <fwb-spinner size="10" color="green" />
          </div>
        </template>
        <p v-if="isError" class="text-center font-principal mb-8">
          No se han podido cargar las recetas.
        </p>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 items-stretch">
          <RecetaPortada v-for="receta in recetas?.data" :key="receta.id" :receta="receta" />
        </div>
        <div class="mt-10 flex justify-center">
          <TailwindPagination
            v-if="recetas"
            :data="recetas"
            :active-classes="['border-terracota-oscuro', 'text-terracota-oscuro', 'hover:bg-crema']"
            @pagination-change-page="cambiarPagina"
          />
        </div>
      </section>
    </div>
  </GuestLayout>
</template>

<style scoped></style>
