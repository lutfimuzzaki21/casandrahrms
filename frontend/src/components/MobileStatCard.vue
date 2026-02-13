<template>
  <v-card
    class="mobile-stat-card"
    :class="`mobile-stat-card--${color}`"
    elevation="4"
    @click="handleClick"
  >
    <div class="card-background">
      <v-icon :icon="icon" size="80" class="background-icon"></v-icon>
    </div>
    
    <v-card-text class="pa-4">
      <div class="d-flex align-center mb-3">
        <v-avatar :color="color" size="48" class="card-icon">
          <v-icon :icon="icon" size="28" color="white"></v-icon>
        </v-avatar>
        <v-spacer></v-spacer>
        <v-chip
          v-if="badge"
          :color="badgeColor"
          size="small"
          variant="flat"
        >
          {{ badge }}
        </v-chip>
      </div>

      <div class="text-h4 font-weight-bold mb-1 card-value">
        {{ value }}
      </div>

      <div class="text-subtitle-2 text-medium-emphasis card-title">
        {{ title }}
      </div>

      <div v-if="subtitle" class="text-caption text-medium-emphasis mt-1">
        {{ subtitle }}
      </div>

      <v-progress-linear
        v-if="progress !== undefined"
        :model-value="progress"
        :color="color"
        height="4"
        rounded
        class="mt-3"
      ></v-progress-linear>
    </v-card-text>

    <v-divider v-if="action"></v-divider>

    <v-card-actions v-if="action" class="pa-2">
      <v-btn
        :color="color"
        variant="text"
        size="small"
        :prepend-icon="actionIcon"
        block
      >
        {{ action }}
      </v-btn>
    </v-card-actions>
  </v-card>
</template>

<script setup>
const props = defineProps({
  title: {
    type: String,
    required: true
  },
  value: {
    type: [String, Number],
    required: true
  },
  subtitle: {
    type: String,
    default: ''
  },
  icon: {
    type: String,
    required: true
  },
  color: {
    type: String,
    default: 'primary'
  },
  badge: {
    type: [String, Number],
    default: ''
  },
  badgeColor: {
    type: String,
    default: 'error'
  },
  progress: {
    type: Number,
    default: undefined
  },
  action: {
    type: String,
    default: ''
  },
  actionIcon: {
    type: String,
    default: 'mdi-arrow-right'
  },
  to: {
    type: String,
    default: ''
  }
})

const emit = defineEmits(['click'])

const handleClick = () => {
  emit('click')
}
</script>

<style scoped>
.mobile-stat-card {
  border-radius: 16px;
  position: relative;
  overflow: hidden;
  transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
  cursor: pointer;
  min-height: 180px;
}

.mobile-stat-card:active {
  transform: scale(0.98);
}

.card-background {
  position: absolute;
  top: -10px;
  right: -10px;
  opacity: 0.08;
  pointer-events: none;
}

.background-icon {
  transform: rotate(-15deg);
}

.card-icon {
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
  transition: all 0.3s ease;
}

.mobile-stat-card:hover .card-icon {
  transform: scale(1.1);
}

.card-value {
  font-size: 2rem !important;
  line-height: 1.2;
  transition: all 0.3s ease;
}

.card-title {
  font-weight: 600;
}

/* Color Variants */
.mobile-stat-card--primary {
  border-left: 4px solid rgb(var(--v-theme-primary));
}

.mobile-stat-card--success {
  border-left: 4px solid rgb(var(--v-theme-success));
}

.mobile-stat-card--warning {
  border-left: 4px solid rgb(var(--v-theme-warning));
}

.mobile-stat-card--error {
  border-left: 4px solid rgb(var(--v-theme-error));
}

.mobile-stat-card--info {
  border-left: 4px solid rgb(var(--v-theme-info));
}

/* Touch Ripple Effect */
.mobile-stat-card::before {
  content: '';
  position: absolute;
  top: 50%;
  left: 50%;
  width: 0;
  height: 0;
  border-radius: 50%;
  background: rgba(var(--v-theme-on-surface), 0.1);
  transform: translate(-50%, -50%);
  transition: width 0.6s, height 0.6s;
}

.mobile-stat-card:active::before {
  width: 300px;
  height: 300px;
}
</style>
