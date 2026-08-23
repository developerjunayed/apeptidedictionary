<?php
/**
 * Template Name: Protocol Request
 *
 * Logged-in users submit a protocol request; the form POSTs via AJAX to
 * pd_submit_protocol_request. Guests are redirected to the auth page.
 *
 * @package Peptide_Dictionary
 */

// Guests → auth page.
if ( ! is_user_logged_in() ) {
	wp_safe_redirect( wp_login_url( get_permalink() ) );
	exit;
}

$current_user = wp_get_current_user();

get_header();
?>

<main class="bg-slate-50 min-h-screen py-12 px-4 sm:px-6 lg:px-8"
      x-data="{
          step: 'form',
          loading: false,
          errors: {},
          hasError(field) { return !!this.errors[field]; },
          async submit(e) {
              this.loading = true;
              this.errors  = {};
              const data   = new FormData(e.target);
              try {
                  const res  = await fetch(pdRequest.ajaxUrl, { method: 'POST', body: data });
                  const json = await res.json();
                  if (json.success) {
                      this.step = 'success';
                  } else {
                      this.errors = json.data?.fields ?? {};
                      if (json.data?.message) alert(json.data.message);
                  }
              } catch {
                  alert('<?php echo esc_js( __( 'A network error occurred. Please try again.', 'peptide-dictionary' ) ); ?>');
              } finally {
                  this.loading = false;
              }
          }
      }">

    <div class="max-w-2xl mx-auto">

        <!-- ── Success state ──────────────────────────────────────────────── -->
        <div x-show="step === 'success'" x-cloak class="text-center space-y-6 py-16">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-emerald-100 text-emerald-600 mx-auto">
                <i data-lucide="check-circle-2" class="w-8 h-8"></i>
            </div>
            <h1 class="text-2xl font-black text-slate-900">
                <?php esc_html_e( 'Request Submitted', 'peptide-dictionary' ); ?>
            </h1>
            <p class="text-slate-500 text-sm max-w-md mx-auto">
                <?php esc_html_e( 'Thank you. Our editorial team will review your submission and respond within 5-10 business days. You will receive a confirmation email shortly.', 'peptide-dictionary' ); ?>
            </p>
            <a href="<?php echo esc_url( home_url( '/' ) ); ?>"
               class="inline-flex items-center gap-2 px-6 py-2.5 rounded-full bg-brand-500 hover:bg-brand-600 text-white text-sm font-semibold transition">
                <i data-lucide="home" class="w-4 h-4"></i>
                <?php esc_html_e( 'Back to Home', 'peptide-dictionary' ); ?>
            </a>
        </div>

        <!-- ── Form state ─────────────────────────────────────────────────── -->
        <div x-show="step === 'form'">

            <!-- Header -->
            <div class="mb-8 space-y-1">
                <div class="flex items-center gap-2 text-brand-600 text-xs font-bold uppercase tracking-widest mb-3">
                    <i data-lucide="flask-conical" class="w-4 h-4"></i>
                    <?php esc_html_e( 'Researcher Submission', 'peptide-dictionary' ); ?>
                </div>
                <h1 class="text-3xl font-black text-slate-900 tracking-tight">
                    <?php esc_html_e( 'Request a Protocol', 'peptide-dictionary' ); ?>
                </h1>
                <p class="text-slate-500 text-sm">
                    <?php esc_html_e( 'Submit a peer-reviewed peptide dosing protocol for editorial review. All submissions must be supported by at least one PubMed-indexed source.', 'peptide-dictionary' ); ?>
                </p>
            </div>

            <!-- Guidelines callout -->
            <div class="bg-brand-50 border border-brand-200 rounded-2xl p-4 mb-6 flex gap-3">
                <i data-lucide="info" class="w-4 h-4 text-brand-600 shrink-0 mt-0.5"></i>
                <div class="text-xs text-brand-800 space-y-1">
                    <p class="font-bold"><?php esc_html_e( 'Submission Requirements', 'peptide-dictionary' ); ?></p>
                    <ul class="list-disc list-inside space-y-0.5 font-medium">
                        <li><?php esc_html_e( 'Peptide name + CAS number (if known)', 'peptide-dictionary' ); ?></li>
                        <li><?php esc_html_e( 'At least one PubMed ID (PMID) or DOI', 'peptide-dictionary' ); ?></li>
                        <li><?php esc_html_e( 'Intended research application described clearly', 'peptide-dictionary' ); ?></li>
                    </ul>
                </div>
            </div>

            <!-- Form -->
            <form @submit.prevent="submit($event)"
                  class="pd-req-form bg-white rounded-3xl border border-slate-200 shadow-sm p-6 sm:p-8 space-y-5">

                <input type="hidden" name="action" value="pd_submit_protocol_request">
                <?php wp_nonce_field( 'pd_protocol_request', 'pd_nonce' ); ?>

                <!-- Row: peptide name + CAS -->
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="pd-req-label" for="pr-peptide-name">
                            <?php esc_html_e( 'Peptide Name', 'peptide-dictionary' ); ?>
                            <span class="text-red-500 ml-0.5">*</span>
                        </label>
                        <input type="text" id="pr-peptide-name" name="peptide_name" required
                               placeholder="<?php esc_attr_e( 'e.g. BPC-157', 'peptide-dictionary' ); ?>"
                               :class="hasError('peptide_name') ? 'pd-req-input-err' : 'pd-req-input'">
                        <p x-show="hasError('peptide_name')" x-text="errors.peptide_name" class="pd-req-err-msg"></p>
                    </div>
                    <div>
                        <label class="pd-req-label" for="pr-cas">
                            <?php esc_html_e( 'CAS Number', 'peptide-dictionary' ); ?>
                            <span class="text-slate-400 font-normal ml-1 normal-case tracking-normal"><?php esc_html_e( '(optional)', 'peptide-dictionary' ); ?></span>
                        </label>
                        <input type="text" id="pr-cas" name="cas_number"
                               placeholder="<?php esc_attr_e( 'e.g. 137525-51-0', 'peptide-dictionary' ); ?>"
                               class="pd-req-input">
                    </div>
                </div>

                <!-- Research application -->
                <div>
                    <label class="pd-req-label" for="pr-application">
                        <?php esc_html_e( 'Research Application', 'peptide-dictionary' ); ?>
                        <span class="text-red-500 ml-0.5">*</span>
                    </label>
                    <select id="pr-application" name="application" required
                            :class="hasError('application') ? 'pd-req-input-err' : 'pd-req-input'">
                        <option value=""><?php esc_html_e( '— Select application type —', 'peptide-dictionary' ); ?></option>
                        <option value="reconstitution"><?php esc_html_e( 'Reconstitution Guide', 'peptide-dictionary' ); ?></option>
                        <option value="titration"><?php esc_html_e( 'Titration / Dosing Schedule', 'peptide-dictionary' ); ?></option>
                        <option value="pharmacokinetics"><?php esc_html_e( 'Pharmacokinetic Reference', 'peptide-dictionary' ); ?></option>
                        <option value="stability"><?php esc_html_e( 'Stability & Storage Data', 'peptide-dictionary' ); ?></option>
                        <option value="blend"><?php esc_html_e( 'Blend / Stack Protocol', 'peptide-dictionary' ); ?></option>
                        <option value="other"><?php esc_html_e( 'Other (describe below)', 'peptide-dictionary' ); ?></option>
                    </select>
                    <p x-show="hasError('application')" x-text="errors.application" class="pd-req-err-msg"></p>
                </div>

                <!-- PubMed IDs / DOIs -->
                <div>
                    <label class="pd-req-label" for="pr-pubmed">
                        <?php esc_html_e( 'PubMed IDs or DOIs', 'peptide-dictionary' ); ?>
                        <span style="font-weight:400;color:#94a3b8;font-size:11px;margin-left:4px;"><?php esc_html_e( '(optional)', 'peptide-dictionary' ); ?></span>
                    </label>
                    <input type="text" id="pr-pubmed" name="pubmed_ids"
                           placeholder="<?php esc_attr_e( 'e.g. PMID: 12345678, DOI: 10.1016/j.peptides.2020.01.001', 'peptide-dictionary' ); ?>"
                           :class="hasError('pubmed_ids') ? 'pd-req-input-err' : 'pd-req-input'">
                    <p class="text-[11px] text-slate-400 mt-1"><?php esc_html_e( 'Separate multiple references with commas.', 'peptide-dictionary' ); ?></p>
                    <p x-show="hasError('pubmed_ids')" x-text="errors.pubmed_ids" class="pd-req-err-msg"></p>
                </div>

                <!-- Additional notes -->
                <div>
                    <label class="pd-req-label" for="pr-notes">
                        <?php esc_html_e( 'Additional Notes', 'peptide-dictionary' ); ?>
                    </label>
                    <textarea id="pr-notes" name="notes" rows="4"
                              placeholder="<?php esc_attr_e( 'Describe why this protocol is needed, what the existing library is missing, or any other relevant context.', 'peptide-dictionary' ); ?>"
                              class="pd-req-input resize-none"></textarea>
                </div>

                <!-- Agreement -->
                <label class="flex items-start gap-3 cursor-pointer">
                    <input type="checkbox" name="agree" value="1" required
                           class="mt-0.5 rounded border-slate-300 text-brand-500 focus:ring-brand-500">
                    <span class="text-xs text-slate-600">
                        <?php esc_html_e( 'I confirm this submission is for academic research reference purposes only, and the cited sources accurately support the data requested.', 'peptide-dictionary' ); ?>
                    </span>
                </label>

                <!-- Submit -->
                <div class="flex items-center justify-between pt-2">
                    <p class="text-[11px] text-slate-400">
                        <?php
                        printf(
                            /* translators: user display name */
                            esc_html__( 'Submitting as %s', 'peptide-dictionary' ),
                            '<strong>' . esc_html( $current_user->display_name ?: $current_user->user_login ) . '</strong>'
                        );
                        ?>
                    </p>
                    <button type="submit"
                            :disabled="loading"
                            class="inline-flex items-center gap-2 px-6 py-2.5 rounded-full bg-brand-500 hover:bg-brand-600 disabled:opacity-60 text-white text-sm font-bold transition">
                        <span x-text="loading ? '<?php echo esc_js( __( 'Submitting…', 'peptide-dictionary' ) ); ?>' : '<?php echo esc_js( __( 'Submit Request', 'peptide-dictionary' ) ); ?>'"></span>
                        <i data-lucide="send" class="w-4 h-4" x-show="!loading"></i>
                    </button>
                </div>

            </form><!-- /.form -->

        </div><!-- /.form-state -->

    </div><!-- /.max-w-2xl -->

</main>

<style>
.pd-req-label {
    display: block;
    font-size: .7rem;
    font-weight: 700;
    color: #475569;
    text-transform: uppercase;
    letter-spacing: .06em;
    margin-bottom: 6px;
}
.pd-req-input,
.pd-req-input-err {
    width: 100%;
    padding: 10px 14px;
    border-radius: .75rem;
    font-size: .8rem;
    color: #1e293b;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    outline: none;
    transition: border-color .15s, box-shadow .15s;
    -webkit-appearance: none;
    appearance: none;
}
.pd-req-input:focus {
    border-color: #307055;
    box-shadow: 0 0 0 3px rgba(48,112,85,.12);
    background: #fff;
}
.pd-req-input-err {
    border-color: #ef4444;
    background: #fff5f5;
}
.pd-req-err-msg {
    font-size: .7rem;
    color: #dc2626;
    margin-top: 4px;
    font-weight: 600;
}
</style>

<?php get_footer(); ?>
