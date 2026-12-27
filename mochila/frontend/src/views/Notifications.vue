<template>
  <div class="container notifications-page">
    <div class="page-header page-header-row">
      <div>
        <h1>Notificaciones</h1>
        <p>Novedades de Mochila y de tu cuenta en un solo lugar.</p>
      </div>
      <button
        type="button"
        class="btn btn-ghost btn-sm mark-all"
        :disabled="!notifications.unreadCount"
        @click="notifications.markAllRead()"
      >
        <GlyphIcon name="check" :size="16" />
        Marcar todas como leídas
      </button>
    </div>

    <section class="notif-list-page">
      <router-link
        v-for="item in notifications.items"
        :key="item.id"
        :to="item.to"
        class="notif-card"
        :class="{ unread: !notifications.isRead(item.id) }"
        @click="notifications.markRead(item.id)"
      >
        <span class="notif-card-icon" :style="{ '--k': kindOf(item).color }">
          <GlyphIcon :name="kindOf(item).glyph" :size="20" />
        </span>

        <span class="notif-card-body">
          <span class="notif-card-text">{{ item.title }}</span>
          <span class="notif-card-meta">
            <span v-if="!notifications.isRead(item.id)" class="new-chip">Nueva</span>
            <span>{{ item.time }}</span>
          </span>
        </span>

        <img v-if="item.image" :src="item.image" alt="" class="notif-card-thumb" loading="lazy" />
        <span v-else class="notif-card-thumb notif-card-thumb-empty">
          <GlyphIcon :name="kindOf(item).glyph" :size="22" />
        </span>
      </router-link>
    </section>
  </div>
</template>

<script setup>
import GlyphIcon from '@/components/ui/icons/GlyphIcon.vue'
import { NOTIFICATION_KINDS, useNotificationsStore } from '@/stores/notifications'

const notifications = useNotificationsStore()

function kindOf(item) {
  return NOTIFICATION_KINDS[item.kind] || NOTIFICATION_KINDS.movie
}
</script>

<style scoped>
.page-header-row {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 1rem;
  flex-wrap: wrap;
}

.mark-all {
  flex-shrink: 0;
  border-radius: 999px;
}

.notif-list-page {
  display: flex;
  flex-direction: column;
  gap: 0.7rem;
  max-width: 860px;
  padding-bottom: 2rem;
}

.notif-card {
  display: flex;
  align-items: center;
  gap: 1rem;
  padding: 1rem 1.1rem;
  border-radius: var(--radius-lg);
  border: 1px solid var(--border);
  background: var(--bg-elevated);
  color: inherit;
  box-shadow: var(--shadow-soft);
  transition: border-color 0.15s ease, background-color 0.15s ease, transform 0.15s ease;
}

.notif-card:hover {
  border-color: color-mix(in srgb, var(--accent) 45%, var(--border));
  transform: translateY(-1px);
}

.notif-card.unread {
  background: color-mix(in srgb, var(--accent) 6%, var(--bg-elevated));
}

.notif-card-icon {
  flex-shrink: 0;
  width: 46px;
  height: 46px;
  display: grid;
  place-items: center;
  border-radius: 14px;
  background: color-mix(in srgb, var(--k, var(--accent)) 15%, transparent);
  border: 1px solid color-mix(in srgb, var(--k, var(--accent)) 38%, transparent);
  color: var(--k, var(--accent));
}

.notif-card-body {
  flex: 1;
  min-width: 0;
  display: flex;
  flex-direction: column;
  gap: 0.3rem;
}

.notif-card-text {
  font-size: 0.95rem;
  font-weight: 700;
  line-height: 1.35;
  color: var(--text);
}

.notif-card.unread .notif-card-text {
  color: var(--text);
}

.notif-card-meta {
  display: flex;
  align-items: center;
  gap: 0.55rem;
  font-size: 0.8rem;
  color: var(--text-faint);
}

.new-chip {
  padding: 0.1rem 0.55rem;
  border-radius: 999px;
  background: var(--gradient-accent);
  color: #fff;
  font-size: 0.66rem;
  font-weight: 800;
  letter-spacing: 0.03em;
  text-transform: uppercase;
}

.notif-card-thumb {
  flex-shrink: 0;
  width: 92px;
  height: 60px;
  object-fit: cover;
  border-radius: 12px;
  background: var(--surface);
  border: 1px solid var(--border);
}

.notif-card-thumb-empty {
  display: grid;
  place-items: center;
  color: var(--text-faint);
  background: var(--surface);
}

@media (max-width: 560px) {
  .notif-card {
    gap: 0.75rem;
    padding: 0.85rem;
  }

  .notif-card-icon {
    width: 40px;
    height: 40px;
  }

  .notif-card-thumb {
    width: 64px;
    height: 44px;
  }

  .mark-all span,
  .mark-all {
    font-size: 0.8rem;
  }
}
</style>
