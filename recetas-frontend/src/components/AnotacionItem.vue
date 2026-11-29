<script setup>
import { storeToRefs } from 'pinia'
import { computed, inject, ref } from 'vue'
import { useAuthStore } from '../stores/auth'
import { useEliminarAnotacion } from '../composables/useAnotaciones'
import AnotacionForm from './AnotacionForm.vue'
import SecondaryButton from './SecondaryButton.vue'
import StarRating from './StarRating.vue'

const props = defineProps({
  anotacion: {
    type: Object,
    required: true,
  },
  slug: {
    type: String,
    required: true,
  },
})
const swal = inject('$swal')
const { user } = storeToRefs(useAuthStore())
const { mutate: eliminar } = useEliminarAnotacion(props.slug)
const editando = ref(false)

const fechaPrueba = computed(() => {
  const [anio, mes, dia] = props.anotacion.fecha_prueba.split('-')
  return `${dia}-${mes}-${anio}`
})

// el autor gestiona su nota; un admin, todas
const puedesGestionar = computed(() => {
  if (!user.value) return false
  return user.value.id === props.anotacion.autor?.id || !!user.value.is_admin
})

const confirmarBorrado = () => {
  swal({
    icon: 'warning',
    text: '¿Seguro que desea eliminar esta nota?',
    showDenyButton: true,
    denyButtonText: 'No',
  }).then((result) => {
    if (result.isConfirmed) eliminar(props.anotacion.id)
  })
}
</script>
<template>
  <li
    class="p-5 border border-antracita/40 rounded-sm shadow-sm bg-crema/40"
    :class="{ 'md:col-span-2': editando }"
  >
    <AnotacionForm
      v-if="editando"
      :slug="slug"
      :anotacion="anotacion"
      @terminado="editando = false"
    />
    <template v-else>
      <div class="flex items-start justify-between gap-4 text-sm">
        <p class="font-semibold">{{ anotacion.autor?.name }}</p>

        <div v-if="puedesGestionar" class="flex gap-1 shrink-0 -mt-1 -mr-1">
          <button
            type="button"
            title="Editar nota"
            class="p-1 rounded-sm text-antracita/60 hover:text-terracota-oscuro focus:outline-none focus-visible::ring-2 focus-visible:ring-terracota"
            @click="editando = true"
          >
            <span class="sr-only">Editar nota</span>
            <svg
              xmlns="http://www.w3.org/2000/svg"
              fill="none"
              viewBox="0 0 24 24"
              stroke-width="2"
              stroke="currentColor"
              class="w-5 h-5"
              aria-hidden="true"
            >
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10"
              />
            </svg>
          </button>
          <button
            type="button"
            title="Borrar nota"
            class="p-1 rounded-sm text-antracita/60 hover:text-red-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-terracota"
            @click="confirmarBorrado"
          >
            <span class="sr-only">Borrar nota</span>
            <svg
              xmlns="http://www.w3.org/2000/svg"
              fill="none"
              viewBox="0 0 24 24"
              stroke-width="2"
              stroke="currentColor"
              class="w-5 h-5"
              aria-hidden="true"
            >
              <path
                stroke-linecap="round"
                stroke-linejoin="round"
                d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"
              />
            </svg>
          </button>
        </div>
      </div>
      <div class="mt-1 flex items-center justify-between gap-4 text-sm text-antracita/70">
        <StarRating :model-value="anotacion.valoracion" />
        <span>Probada el {{ fechaPrueba }}</span>
      </div>
      <p class="mt-2 whitespace-pre-line">{{ anotacion.texto }}</p>
    </template>
  </li>
</template>
