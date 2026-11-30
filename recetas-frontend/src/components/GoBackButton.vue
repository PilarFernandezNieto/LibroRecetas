<script setup>
import { RouterLink } from 'vue-router'
import { useRouter } from 'vue-router'

const router = useRouter()
const props = defineProps({
  type: {
    type: [String, Object],
    default: 'button',
  },
  to: {
    type: String,
    default: '',
  },
})
const goBack = () => {
  if (props.to) {
    router.push(props.to)
  } else if (window.history.state?.back) {
    // Hay una página anterior dentro de la web: volver a ella
    router.back()
  } else {
    // Se ha llegado directamente (enlace, favorito): ir a la portada
    router.push({ name: 'home' })
  }
}
</script>

<template>
  <button
    type="button"
    @click="goBack"
    class="inline-flex items-center justify-center px-6 py-2.5 bg-transparent border border-antracita/80 hover:border-terracota rounded-sm font-principal font-semibold text-sm text-antracita/80 hover:bg-terracota hover:text-papel focus:outline-none disabled:opacity-25 transition ease-in-out duration-150"
  >
    <slot />
  </button>
</template>
