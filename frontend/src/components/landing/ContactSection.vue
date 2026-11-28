<template>
  <section id="contact" class="contact-section">
    <div class="wrap">
      <!-- Header -->
      <header class="section-header">
        <span class="eyebrow">Get a quote</span>
        <h2>{{ sectionTitle || "Ready to ship? Let's talk." }}</h2>
        <p>
          {{
            sectionSubtitle ||
            "Tell us what you're shipping and where, and we'll send a competitive quote within one business day. No obligation."
          }}
        </p>
      </header>

      <!-- ================= FULL-WIDTH CONTACT BANNER ================= -->
      <div class="contact-banner">
        <div v-for="(contact, i) in contactsToShow" :key="contact.id || i" class="banner-row">
          <div class="banner-intro">
            <span v-if="contact.subtitle" class="banner-sub">{{ contact.subtitle }}</span>
            <h3>{{ contact.title || 'Reach us directly' }}</h3>
            <p v-if="contact.content">{{ contact.content }}</p>
          </div>

          <ul class="banner-details">
            <li v-if="contact.phone">
              <span class="detail-icon">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"
                  stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path
                    d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2Z" />
                </svg>
              </span>
              <div>
                <small>Call for any query</small>
                <a :href="'tel:' + contact.phone.replace(/\s/g, '')" class="mono">{{ contact.phone }}</a>
              </div>
            </li>
            <li v-if="contact.email">
              <span class="detail-icon">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"
                  stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <rect x="2" y="4" width="20" height="16" rx="2" />
                  <path d="m22 7-10 6L2 7" />
                </svg>
              </span>
              <div>
                <small>Email</small>
                <a :href="'mailto:' + contact.email">{{ contact.email }}</a>
              </div>
            </li>
            <li v-if="contact.address">
              <span class="detail-icon">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"
                  stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 0 1 16 0Z" />
                  <circle cx="12" cy="10" r="3" />
                </svg>
              </span>
              <div>
                <small>Address</small>
                <span>{{ contact.address }}</span>
              </div>
            </li>
          </ul>
        </div>
      </div>

      <!-- ================= TWO EQUAL COLUMNS: FORM | MAP ================= -->
      <div class="contact-grid">
        <!-- Form -->
        <div class="card form-card">
          <div class="card-head">
            <span class="head-icon">
              <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"
                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z" />
                <path d="M14 3v6h6M8 13h8M8 17h5" />
              </svg>
            </span>
            <div class="head-text">
              <h3>Request a quote</h3>
              <p>Fields marked * are required.</p>
            </div>
          </div>

          <form @submit.prevent="submitQuote" novalidate>
            <div class="form-row">
              <div class="field">
                <label for="q-name">Your name *</label>
                <input id="q-name" type="text" v-model.trim="form.name" placeholder="Full name" autocomplete="name"
                  required />
              </div>
              <div class="field">
                <label for="q-email">Email *</label>
                <input id="q-email" type="email" v-model.trim="form.email" placeholder="you@example.com"
                  autocomplete="email" required />
              </div>
            </div>

            <div class="form-row">
              <div class="field">
                <label for="q-mobile">Mobile number</label>
                <input id="q-mobile" type="tel" v-model.trim="form.mobile" placeholder="+92 3XX XXXXXXX"
                  autocomplete="tel" />
              </div>
              <div class="field">
                <label for="q-service">Service</label>
                <div class="select-wrap">
                  <select id="q-service" v-model="form.service">
                    <option value="">Choose a shipping service</option>
                    <optgroup label="International freight">
                      <option value="USA to Pakistan Air">Air freight: USA to Pakistan</option>
                      <option value="USA to Pakistan Sea">Ocean freight: USA to Pakistan</option>
                      <option value="Pakistan to USA Air">Air freight: Pakistan to USA</option>
                      <option value="Pakistan to USA Sea">Ocean freight: Pakistan to USA</option>
                    </optgroup>
                    <optgroup label="Customs and delivery">
                      <option value="Customs Clearance Pakistan">Customs clearance: Pakistan</option>
                      <option value="Customs Clearance USA">Customs clearance: USA</option>
                      <option value="Door-to-Door Pakistan">Door-to-door: Pakistan</option>
                      <option value="Door-to-Door USA">Door-to-door: USA</option>
                    </optgroup>
                    <optgroup label="Storage and fulfillment">
                      <option value="Warehousing USA">Warehousing: USA</option>
                      <option value="Warehousing Pakistan">Warehousing: Pakistan</option>
                      <option value="E-commerce Fulfillment">E-commerce fulfillment</option>
                    </optgroup>
                    <optgroup label="Cargo types">
                      <option value="Personal Effects Shipping">Personal effects / household goods</option>
                      <option value="Commercial Cargo">Commercial cargo</option>
                      <option value="Vehicle Shipping">Vehicle shipping</option>
                    </optgroup>
                    <option value="Consultation">Consultation / general quote</option>
                  </select>
                </div>
              </div>
            </div>

            <div class="field field-grow">
              <label for="q-note">Shipment details</label>
              <textarea id="q-note" v-model="form.note"
                placeholder="Item type, approximate weight, pickup and delivery city..."></textarea>
            </div>

            <button type="submit" class="btn-submit" :disabled="submitting">
              <span v-if="submitting" class="spinner" aria-hidden="true"></span>
              {{ submitting ? 'Sending request...' : 'Send request' }}
            </button>

            <transition name="success-fade">
              <div v-if="showSuccess" class="form-success" role="status">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2"
                  stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <circle cx="12" cy="12" r="10" />
                  <path d="m8 12.5 2.8 2.8L16 9.5" />
                </svg>
                <span>Request received. Our agent will contact you by phone or email shortly.</span>
              </div>
            </transition>
          </form>
        </div>

        <!-- Map -->
        <div class="card map-card">
          <div class="card-head">
            <span class="head-icon">
              <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"
                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 0 1 16 0Z" />
                <circle cx="12" cy="10" r="3" />
              </svg>
            </span>
            <div class="head-text">
              <h3>Visit our office</h3>
              <p>{{ officeAddress }}</p>
            </div>
            <a class="map-link" :href="directionsUrl" target="_blank" rel="noopener">
              Get directions
            </a>
          </div>
          <div class="map-wrap">
            <iframe :src="mapSrc" title="US2PK office location" loading="lazy" allowfullscreen
              referrerpolicy="strict-origin-when-cross-origin"></iframe>
          </div>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup>
import { reactive, computed, ref, onMounted, onBeforeUnmount } from 'vue';
import { useLandingStore } from '@/stores/landingStore';
import { useToast } from '@/composables/useToast';
import api from '@/services/api';

defineProps({
  sectionTitle: { type: String, default: '' },
  sectionSubtitle: { type: String, default: '' }
});

const landingStore = useLandingStore();
const toast = useToast();
const allContacts = computed(() => landingStore.getContact || []);
const submitting = ref(false);

const activeContacts = computed(() => {
  if (Array.isArray(allContacts.value)) {
    return allContacts.value.filter((c) => c.status !== false);
  }
  return allContacts.value ? [allContacts.value] : [];
});

/* Fallback when the store has no contact yet */
const contactsToShow = computed(() =>
  activeContacts.value.length
    ? activeContacts.value
    : [
      {
        title: 'Request A Free Quote!',
        subtitle: 'Get In Touch',
        content:
          "Tell us what you need and we'll give you a competitive price – no obligation. Our logistics experts are ready to assist you with all your shipping needs from the USA to Pakistan.",
        phone: '+92 301 5579810',
        email: 'admin@us2pk.com',
        address: 'Lahore, Pakistan'
      }
    ]
);

/* Map */
const mapSrc =
  'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3401.8698648309355!2d74.32031447463449!3d31.500260648137413!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3919050025bfb041%3A0xfb3a428715d06a03!2sUS2PK!5e0!3m2!1sen!2s!4v1795907001029!5m2!1sen!2s';
const directionsUrl =
  'https://www.google.com/maps/dir/?api=1&destination=31.500260648137413,74.32031447463449';
const officeAddress = computed(
  () => activeContacts.value.find((c) => c.address)?.address || 'Lahore, Pakistan'
);

/* Form */
const form = reactive({ name: '', email: '', mobile: '', service: '', note: '' });
const showSuccess = ref(false);
let successTimer = null;

const submitQuote = async () => {
  if (!form.name || !form.email) {
    toast.warning('Please enter your name and email.');
    return;
  }

  submitting.value = true;
  showSuccess.value = false;
  try {
    await api.post('/quotes', form);
    toast.success('Request received. Our team will contact you soon.');
    showSuccess.value = true;
    clearTimeout(successTimer);
    successTimer = setTimeout(() => (showSuccess.value = false), 8000);
    Object.assign(form, { name: '', email: '', mobile: '', service: '', note: '' });
  } catch (error) {
    toast.error(error.response?.data?.message || 'Something went wrong. Please try again.');
  } finally {
    submitting.value = false;
  }
};

onMounted(() => landingStore.fetchLandingData());
onBeforeUnmount(() => clearTimeout(successTimer));
</script>

<style scoped>
.contact-section {
  --navy: #0f1b3d;
  --amber: #e0a93a;
  --teal: #2c8c86;
  --cream: #edeae0;
  --line: #e4e0d2;
  --ink: #12141c;
  --muted: #5b5f6e;

  padding: 96px 0;
  background: var(--cream);
}

.wrap {
  max-width: 1180px;
  margin: 0 auto;
  padding: 0 32px;
}

/* ---------- Header ---------- */
.section-header {
  text-align: center;
  max-width: 660px;
  margin: 0 auto 44px;
}

.eyebrow {
  display: inline-block;
  font: 600 12.5px 'IBM Plex Mono', monospace;
  letter-spacing: 0.1em;
  text-transform: uppercase;
  color: #b9801a;
  margin-bottom: 14px;
}

.section-header h2 {
  font: 700 40px/1.15 'Space Grotesk', sans-serif;
  color: var(--navy);
  margin: 0 0 16px;
  letter-spacing: -0.01em;
}

.section-header p {
  font: 400 16.5px/1.65 'Inter', sans-serif;
  color: var(--muted);
  margin: 0;
}

/* ---------- Full-width contact banner ---------- */
.contact-banner {
  width: 100%;
  margin-bottom: 28px;
  background: var(--navy);
  color: #fff;
  border-radius: 14px;
  box-shadow: 0 16px 40px -16px rgba(15, 27, 61, 0.45);
  overflow: hidden;
}

.banner-row {
  display: grid;
  grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr);
  gap: 40px;
  align-items: center;
  padding: 36px 40px;
}

.banner-row+.banner-row {
  border-top: 1px solid rgba(255, 255, 255, 0.12);
}

.banner-sub {
  display: block;
  font: 500 13px 'Inter', sans-serif;
  color: var(--amber);
  margin-bottom: 8px;
}

.banner-intro h3 {
  font: 700 28px/1.2 'Space Grotesk', sans-serif;
  margin: 0 0 12px;
  color: #fff;
}

.banner-intro p {
  font: 400 15px/1.7 'Inter', sans-serif;
  color: rgba(255, 255, 255, 0.75);
  margin: 0;
  max-width: 56ch;
}

.banner-details {
  list-style: none;
  margin: 0;
  padding: 0;
  display: grid;
  gap: 12px;
}

.banner-details li {
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 14px 18px;
  background: rgba(255, 255, 255, 0.06);
  border: 1px solid rgba(255, 255, 255, 0.1);
  border-radius: 10px;
}

.detail-icon {
  flex-shrink: 0;
  width: 42px;
  height: 42px;
  display: grid;
  place-items: center;
  color: var(--navy);
  background: var(--amber);
  border-radius: 10px;
}

.banner-details small {
  display: block;
  font: 400 12.5px 'Inter', sans-serif;
  color: rgba(255, 255, 255, 0.6);
  margin-bottom: 2px;
}

.banner-details a,
.banner-details li span:not(.detail-icon) {
  font: 500 15.5px 'Inter', sans-serif;
  color: #fff;
  text-decoration: none;
  word-break: break-word;
}

.banner-details a:hover {
  color: var(--amber);
}

.banner-details a.mono {
  font: 600 17px 'IBM Plex Mono', monospace;
}

/* ---------- Two equal columns ---------- */
.contact-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 28px;
  align-items: stretch;
}

.card {
  background: #fff;
  border: 1px solid var(--line);
  border-radius: 14px;
  box-shadow: 0 1px 2px rgba(15, 27, 61, 0.04), 0 12px 32px -12px rgba(15, 27, 61, 0.12);
  overflow: hidden;
  display: flex;
  flex-direction: column;
}

.card-head {
  display: flex;
  align-items: center;
  gap: 16px;
  min-height: 96px;
  padding: 22px 32px;
  background: var(--navy);
  color: #fff;
}

.head-icon {
  flex-shrink: 0;
  width: 44px;
  height: 44px;
  display: grid;
  place-items: center;
  color: var(--navy);
  background: var(--amber);
  border-radius: 10px;
}

.head-text {
  flex: 1;
  min-width: 0;
}

.card-head h3 {
  font: 600 20px 'Space Grotesk', sans-serif;
  color: #fff;
  margin: 0 0 3px;
}

.card-head p {
  font: 400 13.5px 'Inter', sans-serif;
  color: rgba(255, 255, 255, 0.7);
  margin: 0;
}

/* ---------- Form ---------- */
.form-card form {
  flex: 1;
  display: flex;
  flex-direction: column;
  padding: 28px 32px 32px;
}

.form-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 18px;
  margin-bottom: 18px;
}

.field {
  margin-bottom: 18px;
}

.form-row .field {
  margin-bottom: 0;
}

.field-grow {
  flex: 1;
  display: flex;
  flex-direction: column;
}

.field-grow textarea {
  flex: 1;
}

.field label {
  display: block;
  font: 500 13px 'Inter', sans-serif;
  color: var(--navy);
  margin-bottom: 7px;
}

.field input,
.field select,
.field textarea {
  width: 100%;
  font: 400 14.5px 'Inter', sans-serif;
  color: var(--ink);
  background: #faf9f5;
  border: 1px solid var(--line);
  border-radius: 8px;
  padding: 12px 14px;
  transition: border-color 0.15s ease, box-shadow 0.15s ease, background 0.15s ease;
}

.field textarea {
  resize: vertical;
  min-height: 110px;
}

.field input::placeholder,
.field textarea::placeholder {
  color: #9a9dab;
}

.field input:hover,
.field select:hover,
.field textarea:hover {
  border-color: #cfcab8;
}

.field input:focus,
.field select:focus,
.field textarea:focus {
  outline: none;
  background: #fff;
  border-color: var(--teal);
  box-shadow: 0 0 0 3px rgba(44, 140, 134, 0.18);
}

.select-wrap {
  position: relative;
}

.select-wrap select {
  appearance: none;
  -webkit-appearance: none;
  padding-right: 38px;
  cursor: pointer;
  background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%235b5f6e' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");
  background-repeat: no-repeat;
  background-position: right 12px center;
}

.btn-submit {
  width: 100%;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  padding: 15px 26px;
  font: 600 15.5px 'Space Grotesk', sans-serif;
  color: var(--navy);
  background: var(--amber);
  border: 0;
  border-radius: 8px;
  cursor: pointer;
  transition: background 0.15s ease, box-shadow 0.15s ease, transform 0.15s ease;
}

.btn-submit:hover:not(:disabled) {
  background: #e9b447;
  box-shadow: 0 8px 20px -6px rgba(224, 169, 58, 0.55);
  transform: translateY(-1px);
}

.btn-submit:focus-visible {
  outline: 3px solid rgba(15, 27, 61, 0.35);
  outline-offset: 2px;
}

.btn-submit:disabled {
  opacity: 0.7;
  cursor: not-allowed;
}

.spinner {
  width: 16px;
  height: 16px;
  border: 2px solid rgba(15, 27, 61, 0.25);
  border-top-color: var(--navy);
  border-radius: 50%;
  animation: spin 0.7s linear infinite;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

.form-success {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  margin-top: 16px;
  padding: 14px 16px;
  font: 400 14px/1.5 'Inter', sans-serif;
  color: #1f5f5a;
  background: rgba(44, 140, 134, 0.09);
  border: 1px solid rgba(44, 140, 134, 0.3);
  border-radius: 8px;
}

.form-success svg {
  flex-shrink: 0;
  color: var(--teal);
  margin-top: 1px;
}

.success-fade-enter-active,
.success-fade-leave-active {
  transition: opacity 0.25s ease, transform 0.25s ease;
}

.success-fade-enter-from,
.success-fade-leave-to {
  opacity: 0;
  transform: translateY(-6px);
}

/* ---------- Map card ---------- */
.map-link {
  flex-shrink: 0;
  font: 600 13.5px 'Inter', sans-serif;
  color: var(--navy);
  background: var(--amber);
  padding: 10px 18px;
  border-radius: 8px;
  text-decoration: none;
  transition: background 0.15s ease;
}

.map-link:hover {
  background: #e9b447;
}

.map-link:focus-visible {
  outline: 3px solid rgba(15, 27, 61, 0.35);
  outline-offset: 2px;
}

.map-wrap {
  position: relative;
  flex: 1;
  min-height: 380px;
  background: #e8e5da;
}

/* The iframe is taller than its frame and shifted up, so Google's
   white place card (top-left of the embed) is cropped out of view
   while the pin stays visible and clickable. */
.map-wrap {
  overflow: hidden;
}

.map-wrap iframe {
  position: absolute;
  left: 0;
  top: -170px;
  width: 100%;
  height: calc(100% + 170px);
  border: 0;
  filter: saturate(0.85) contrast(1.02);
}

/* ---------- Responsive ---------- */
@media (max-width: 960px) {
  .section-header h2 {
    font-size: 32px;
  }

  .banner-row {
    grid-template-columns: 1fr;
    gap: 24px;
    padding: 30px 28px;
  }

  .contact-grid {
    grid-template-columns: 1fr;
  }

  .map-wrap {
    min-height: 340px;
  }
}

@media (max-width: 640px) {
  .contact-section {
    padding: 64px 0;
  }

  .wrap {
    padding: 0 16px;
  }

  .section-header {
    margin-bottom: 32px;
  }

  .section-header h2 {
    font-size: 28px;
  }

  .section-header p {
    font-size: 15px;
  }

  .banner-row {
    padding: 24px 20px;
  }

  .banner-intro h3 {
    font-size: 24px;
  }

  .banner-details li {
    padding: 12px 14px;
  }

  .card-head {
    padding: 18px 20px;
    flex-wrap: wrap;
  }

  .form-card form {
    padding: 22px 20px 24px;
  }

  .form-row {
    grid-template-columns: 1fr;
    gap: 18px;
  }

  .map-link {
    width: 100%;
    text-align: center;
  }
}

@media (prefers-reduced-motion: reduce) {

  .btn-submit,
  .success-fade-enter-active,
  .success-fade-leave-active {
    transition: none;
  }

  .spinner {
    animation-duration: 1.5s;
  }
}
</style>
