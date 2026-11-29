<script setup>
import { storeToRefs } from 'pinia'
import { useAnotaciones } from '../composables/useAnotaciones'
import { useAuthStore } from '../stores/auth.js'
import AnotacionForm from './AnotacionForm.vue'
import AnotacionItem from './AnotacionItem.vue'
import { FwbSpinner } from 'flowbite-vue'

import { useRoute } from 'vue-router'
import { computed, ref } from 'vue'
import SecondaryButton from './SecondaryButton.vue'

const { isLoggedIn, user } = storeToRefs(useAuthStore())
const route = useRoute()
const props = defineProps({
  slug: {
    type: String,
    required: true,
  },
})
const { data: anotaciones, isLoading, isError } = useAnotaciones(props.slug)
const mostrarFormulario = ref(false)

// La nota del usuario actual en este receta (undefined si no ha escrito ninguna)
const miAnotacion = computed(() => anotaciones.value?.find((a) => a.autor?.id === user.value?.id))

const estadoUsuario = computed(() => {
  if (!isLoggedIn.value) return 'invitado'
  if (!user.value.email_verified_at) return 'sin-verificar'
  // Sin la lista (cargando o con un error) no sabemos si ya tiene nota: no mostramos nada
  if (!anotaciones.value) return 'sin-datos'
  return miAnotacion.value ? 'ya-anotada' : 'puede-anotar'
})
</script>
<template>
  <section class="mt-4">
    <h2 class="font-titulares text-2xl text-terracota-oscuro mb-4">Notas</h2>

    <div v-if="estadoUsuario !== 'sin-datos'" class="mb-6 font-principal text-antracita/80">
      <p v-if="estadoUsuario === 'invitado'">
        ¿Quieres comentar algo?
        <RouterLink :to="{ name: 'login', query: { redirect: route.fullPath } }" class="underline"
          >Inicia Sesión</RouterLink
        >
        para dejar tu nota.
      </p>
      <p v-else-if="estadoUsuario === 'sin-verificar'">
        <RouterLink :to="{ name: 'verify-email' }" class="underline">Verifica tu correo</RouterLink>
        para poder dejar notas.
      </p>
      <p v-else-if="estadoUsuario === 'ya-anotada'">Ya has dejado tu nota en esta receta.</p>

      <template v-else-if="estadoUsuario === 'puede-anotar'">
        <AnotacionForm
          v-if="mostrarFormulario"
          :slug="slug"
          @terminado="mostrarFormulario = false"
        />
        <SecondaryButton v-else class="mb-4" @click="mostrarFormulario = true"
          >¿Quieres comentar algo?</SecondaryButton
        >
      </template>
    </div>

    <template v-if="isLoading">
      <div class="flex justify-center mb-8"><fwb-spinner size="10" color="green" /></div>
    </template>
    <p v-else-if="isError" class="font-principal text-antracita/70">Ha ocurrido un error</p>
    <p v-else-if="!anotaciones.length" class="font-principal text-antracita/70">
      Todavía no hay notas
    </p>

    <ul v-else class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <AnotacionItem v-for="a in anotaciones" :key="a.id" :anotacion="a" :slug="slug" />
    </ul>
  </section>
</template>
