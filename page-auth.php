<?php
/**
 * Template Name: Auth Portal
 *
 * Custom login / register page. Create a page with slug "auth" and assign
 * this template. All auth links (wp_login_url, register_url) will point here.
 *
 * @package Peptide_Dictionary
 */

// Already logged in → go home.
if ( is_user_logged_in() ) {
	$redirect = isset( $_GET['redirect_to'] ) ? esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ) : home_url( '/' ); // phpcs:ignore
	wp_safe_redirect( $redirect );
	exit;
}

// ── Read state from query string ──────────────────────────────────────────
// phpcs:disable WordPress.Security.NonceVerification.Recommended
$allowed_modes = array( 'login', 'register', 'forgotpassword', 'resetpassword' );
$raw_mode      = isset( $_GET['mode'] ) ? sanitize_key( $_GET['mode'] ) : 'login';
$init_mode     = in_array( $raw_mode, $allowed_modes, true ) ? $raw_mode : 'login';

$redirect_to   = isset( $_GET['redirect_to'] ) ? esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ) : '';
$pd_error      = isset( $_GET['pd_error'] ) ? sanitize_text_field( wp_unslash( $_GET['pd_error'] ) ) : '';
$registered    = ! empty( $_GET['pd_registered'] );
$verified      = ! empty( $_GET['pd_verified'] );
$pw_sent       = ! empty( $_GET['pd_pw_sent'] );
$resent        = ! empty( $_GET['pd_resent'] );
$forgot_sent   = ! empty( $_GET['pd_forgot_sent'] );
$password_set  = ! empty( $_GET['pd_password_set'] );

// Reset-password mode: validate the key before showing the form.
// Use the raw (wp_unslash) value — sanitize_text_field strips special chars in WP keys.
$rp_key        = isset( $_GET['rp_key']   ) ? wp_unslash( $_GET['rp_key']   ) : ''; // phpcs:ignore
$rp_login      = isset( $_GET['rp_login'] ) ? sanitize_user( wp_unslash( $_GET['rp_login'] ) ) : '';
$rp_user       = null;
$rp_key_error  = '';
if ( 'resetpassword' === $init_mode ) {
	if ( $rp_key && $rp_login ) {
		$rp_check = check_password_reset_key( $rp_key, $rp_login );
		if ( is_wp_error( $rp_check ) ) {
			$rp_key_error = 'expired_key' === $rp_check->get_error_code() ? 'reset_key_expired' : 'invalid_reset_key';
		} else {
			$rp_user = $rp_check;
		}
	} else {
		$rp_key_error = 'invalid_reset_key';
	}
}
// phpcs:enable

// ── Human-readable error messages ─────────────────────────────────────────
$error_messages = array(
	'invalid_username'       => __( 'Unknown email or username.', 'peptide-dictionary' ),
	'incorrect_password'     => __( 'Incorrect password. Please try again.', 'peptide-dictionary' ),
	'invalid_email'          => __( 'Please enter a valid email address.', 'peptide-dictionary' ),
	'email_exists'           => __( 'That email address is already registered.', 'peptide-dictionary' ),
	'username_exists'        => __( 'That username is already taken.', 'peptide-dictionary' ),
	'empty_username'         => __( 'Please enter your email or username.', 'peptide-dictionary' ),
	'empty_password'         => __( 'Please enter your password.', 'peptide-dictionary' ),
	'empty_email'            => __( 'Please enter your email address.', 'peptide-dictionary' ),
	'invalid_nonce'          => __( 'Security check failed. Please try again.', 'peptide-dictionary' ),
	'registerdisabled'       => __( 'New registrations are currently closed.', 'peptide-dictionary' ),
	'email_not_verified'     => __( 'Your email address has not been verified. Please check your inbox.', 'peptide-dictionary' ),
	'invalid_verification'   => __( 'The verification link is invalid. Please request a new one.', 'peptide-dictionary' ),
	'verification_expired'   => __( 'The verification link has expired. Please register again or request a new link.', 'peptide-dictionary' ),
	'agree_required'         => __( 'You must confirm that access is for research purposes only to create an account.', 'peptide-dictionary' ),
	'invalid_reset_key'      => __( 'This password reset link is invalid. Please request a new one.', 'peptide-dictionary' ),
	'reset_key_expired'      => __( 'This password reset link has expired. Please request a new one below.', 'peptide-dictionary' ),
	'password_mismatch'      => __( 'Passwords do not match. Please try again.', 'peptide-dictionary' ),
	'password_too_short'     => __( 'Password must be at least 8 characters.', 'peptide-dictionary' ),
);

$error_text = $pd_error ? ( $error_messages[ $pd_error ] ?? __( 'An error occurred. Please try again.', 'peptide-dictionary' ) ) : '';

get_header();
?>

<main class="min-h-screen bg-slate-50 py-12 sm:py-16 px-4 sm:px-6 lg:px-8 flex items-center justify-center"
      x-data="{
          authMode: '<?php echo esc_js( $init_mode ); ?>',
          showLoginPw: false,
          showRegisterPw: false,
          showResetPw1: false,
          showResetPw2: false,
          agreeChecked: false,
          agreeTouched: false,
          submitRegister(e) {
              this.agreeTouched = true;
              if (!this.agreeChecked) { e.preventDefault(); return; }
          }
      }">

	<div class="max-w-md w-full space-y-6">

		<!-- Portal header -->
		<div class="text-center space-y-2">
			<div class="inline-flex items-center justify-center w-12 h-12 rounded-2xl bg-brand-50 border border-brand-200 text-brand-600 mb-2 shadow-sm">
				<i data-lucide="shield-check" class="w-6 h-6" aria-hidden="true"></i>
			</div>
			<h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">
				<?php esc_html_e( 'Researcher Portal', 'peptide-dictionary' ); ?>
			</h1>
			<p class="text-xs sm:text-sm text-slate-500">
				<?php esc_html_e( 'Access peer-reviewed dosing schedules & research tools', 'peptide-dictionary' ); ?>
			</p>
		</div>

		<!-- Auth card -->
		<div class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 shadow-sm space-y-6">

			<!-- ✓ Email verified + password setup sent -->
			<?php if ( $verified && $pw_sent ) : ?>
			<div class="flex items-start gap-2 bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-semibold px-4 py-3 rounded-xl">
				<i data-lucide="shield-check" class="w-4 h-4 shrink-0 mt-0.5" aria-hidden="true"></i>
				<div>
					<div><?php esc_html_e( '✓ Email verified!', 'peptide-dictionary' ); ?></div>
					<div class="font-normal mt-0.5"><?php esc_html_e( 'A "Set your password" email has been sent to your inbox. Click the link in that email, then come back here to sign in.', 'peptide-dictionary' ); ?></div>
				</div>
			</div>
			<?php elseif ( $verified ) : ?>
			<div class="flex items-start gap-2 bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-semibold px-4 py-3 rounded-xl">
				<i data-lucide="shield-check" class="w-4 h-4 shrink-0 mt-0.5" aria-hidden="true"></i>
				<span><?php esc_html_e( '✓ Email verified! You can now sign in.', 'peptide-dictionary' ); ?></span>
			</div>
			<?php endif; ?>

			<!-- ✓ Verification email resent -->
			<?php if ( $resent ) : ?>
			<div class="flex items-start gap-2 bg-sky-50 border border-sky-200 text-sky-700 text-xs font-semibold px-4 py-3 rounded-xl">
				<i data-lucide="mail-check" class="w-4 h-4 shrink-0 mt-0.5" aria-hidden="true"></i>
				<span><?php esc_html_e( 'Verification email resent. Please check your inbox (and spam folder).', 'peptide-dictionary' ); ?></span>
			</div>
			<?php endif; ?>

			<!-- ✓ Account registered — awaiting email verification -->
			<?php if ( $registered ) : ?>
			<div class="flex items-start gap-2 bg-amber-50 border border-amber-200 text-amber-800 text-xs font-semibold px-4 py-3 rounded-xl">
				<i data-lucide="mail" class="w-4 h-4 shrink-0 mt-0.5" aria-hidden="true"></i>
				<div>
					<div><?php esc_html_e( 'Account created! A verification email has been sent to your inbox.', 'peptide-dictionary' ); ?></div>
					<div class="font-normal mt-1 text-amber-700"><?php esc_html_e( 'Please click the link in that email before signing in. Check your spam folder if you don\'t see it.', 'peptide-dictionary' ); ?></div>
				</div>
			</div>
			<?php endif; ?>

			<!-- ✓ Password successfully set -->
			<?php if ( $password_set ) : ?>
			<div class="flex items-start gap-2 bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-semibold px-4 py-3 rounded-xl">
				<i data-lucide="check-circle" class="w-4 h-4 shrink-0 mt-0.5" aria-hidden="true"></i>
				<span><?php esc_html_e( 'Password set! You are now signed in.', 'peptide-dictionary' ); ?></span>
			</div>
			<?php endif; ?>

			<!-- ✓ Forgot-password email sent -->
			<?php if ( $forgot_sent ) : ?>
			<div class="flex items-start gap-2 bg-sky-50 border border-sky-200 text-sky-700 text-xs font-semibold px-4 py-3 rounded-xl">
				<i data-lucide="mail-check" class="w-4 h-4 shrink-0 mt-0.5" aria-hidden="true"></i>
				<span><?php esc_html_e( 'If that email is registered, a reset link has been sent. Check your inbox.', 'peptide-dictionary' ); ?></span>
			</div>
			<?php endif; ?>

			<!-- ✗ Error message -->
			<?php if ( $error_text ) : ?>
			<div class="flex items-start gap-2 bg-red-50 border border-red-200 text-red-700 text-xs font-semibold px-4 py-3 rounded-xl">
				<i data-lucide="alert-circle" class="w-4 h-4 shrink-0 mt-0.5" aria-hidden="true"></i>
				<span><?php echo esc_html( $error_text ); ?></span>
			</div>
			<?php endif; ?>

			<!-- Tabs (hidden in forgot/reset modes) -->
			<div x-show="authMode === 'login' || authMode === 'register'"
			     class="pd-auth-tabs grid grid-cols-2 p-1.5 bg-slate-100/80 rounded-2xl border border-slate-200/60 text-xs font-bold" role="tablist">
				<button @click="authMode = 'login'"
				        :class="authMode === 'login' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-700'"
				        class="py-2.5 rounded-xl transition-all duration-150 flex items-center justify-center gap-1.5"
				        role="tab" :aria-selected="authMode === 'login'">
					<i data-lucide="log-in" class="w-3.5 h-3.5" aria-hidden="true"></i>
					<?php esc_html_e( 'Sign In', 'peptide-dictionary' ); ?>
				</button>
				<button @click="authMode = 'register'"
				        :class="authMode === 'register' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-700'"
				        class="py-2.5 rounded-xl transition-all duration-150 flex items-center justify-center gap-1.5"
				        role="tab" :aria-selected="authMode === 'register'">
					<i data-lucide="user-plus" class="w-3.5 h-3.5" aria-hidden="true"></i>
					<?php esc_html_e( 'Register', 'peptide-dictionary' ); ?>
				</button>
			</div>

			<!-- ── LOGIN FORM ──────────────────────────────────────────────── -->
			<form x-show="authMode === 'login'"
			      x-transition:enter="transition ease-out duration-150"
			      x-transition:enter-start="opacity-0 translate-y-1"
			      x-transition:enter-end="opacity-100 translate-y-0"
			      method="post"
			      action="<?php echo esc_url( PD_Custom_Auth::auth_url() ); ?>"
			      class="space-y-4"
			      role="tabpanel">

				<?php wp_nonce_field( 'pd_login', 'pd_login_nonce' ); ?>
				<?php if ( $redirect_to ) : ?>
				<input type="hidden" name="redirect_to" value="<?php echo esc_attr( $redirect_to ); ?>">
				<?php endif; ?>

				<!-- Email / Username -->
				<div>
					<label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2"
					       for="pd-login-email">
						<?php esc_html_e( 'Email or Username', 'peptide-dictionary' ); ?>
					</label>
					<div class="relative">
						<i data-lucide="mail" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true"></i>
						<input type="text"
						       id="pd-login-email"
						       name="log"
						       required
						       autocomplete="username"
						       placeholder="<?php esc_attr_e( 'researcher@lab.org', 'peptide-dictionary' ); ?>"
						       class="w-full pl-10 pr-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:bg-white transition-all">
					</div>
				</div>

				<!-- Password -->
				<div>
					<div class="flex justify-between items-center mb-2">
						<label class="block text-xs font-bold text-slate-700 uppercase tracking-wider" for="pd-login-pw">
							<?php esc_html_e( 'Password', 'peptide-dictionary' ); ?>
						</label>
					<button type="button" @click.prevent="authMode = 'forgotpassword'"
					        class="text-[11px] font-bold text-brand-600 hover:text-brand-700 bg-transparent border-0 cursor-pointer p-0">
						<?php esc_html_e( 'Forgot password?', 'peptide-dictionary' ); ?>
					</button>
					</div>
					<div class="relative">
						<i data-lucide="lock" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true"></i>
						<input :type="showLoginPw ? 'text' : 'password'"
						       id="pd-login-pw"
						       name="pwd"
						       required
						       autocomplete="current-password"
						       placeholder="••••••••"
						       class="w-full pl-10 pr-10 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:bg-white transition-all">
						<button type="button"
						        @click="showLoginPw = !showLoginPw"
						        class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600"
						        :aria-label="showLoginPw ? '<?php esc_attr_e( 'Hide password', 'peptide-dictionary' ); ?>' : '<?php esc_attr_e( 'Show password', 'peptide-dictionary' ); ?>'">
							<i :data-lucide="showLoginPw ? 'eye-off' : 'eye'" class="w-4 h-4" aria-hidden="true"></i>
						</button>
					</div>
				</div>

				<!-- Remember me -->
				<label class="pd-check-label" style="align-items:center !important;">
					<input type="checkbox" name="rememberme" value="forever" class="pd-check-input">
					<span class="pd-check-box" style="margin-top:0;">
						<svg viewBox="0 0 12 12" aria-hidden="true">
							<polyline points="1.5,6 4.5,9.5 10.5,2.5" stroke-linecap="round" stroke-linejoin="round"/>
						</svg>
					</span>
					<span class="pd-check-text"><?php esc_html_e( 'Keep me signed in', 'peptide-dictionary' ); ?></span>
				</label>

				<button type="submit"
				        class="w-full py-3 bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs rounded-xl shadow-sm transition-all flex items-center justify-center gap-2">
					<?php esc_html_e( 'Sign In to Portal', 'peptide-dictionary' ); ?>
					<i data-lucide="arrow-right" class="w-4 h-4" aria-hidden="true"></i>
				</button>
			</form>

			<!-- ── REGISTER FORM ───────────────────────────────────────────── -->
			<form x-show="authMode === 'register'"
			      x-transition:enter="transition ease-out duration-150"
			      x-transition:enter-start="opacity-0 translate-y-1"
			      x-transition:enter-end="opacity-100 translate-y-0"
			      method="post"
			      action="<?php echo esc_url( PD_Custom_Auth::auth_url( 'register' ) ); ?>"
			      class="space-y-4"
			      role="tabpanel"
			      @submit="submitRegister($event)"
			      style="display:none">

				<?php wp_nonce_field( 'pd_register', 'pd_register_nonce' ); ?>

				<!-- Full Name (display name stored in usermeta) -->
				<div>
					<label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2" for="pd-reg-name">
						<?php esc_html_e( 'Full Name', 'peptide-dictionary' ); ?>
					</label>
					<div class="relative">
						<i data-lucide="user" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true"></i>
						<input type="text"
						       id="pd-reg-name"
						       name="display_name"
						       autocomplete="name"
						       placeholder="<?php esc_attr_e( 'Dr. Alex Vance', 'peptide-dictionary' ); ?>"
						       class="w-full pl-10 pr-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:bg-white transition-all">
					</div>
				</div>

				<!-- Email -->
				<div>
					<label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2" for="pd-reg-email">
						<?php esc_html_e( 'Email Address', 'peptide-dictionary' ); ?>
					</label>
					<div class="relative">
						<i data-lucide="mail" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true"></i>
						<input type="email"
						       id="pd-reg-email"
						       name="user_email"
						       required
						       autocomplete="email"
						       placeholder="<?php esc_attr_e( 'alex@researchinst.edu', 'peptide-dictionary' ); ?>"
						       class="w-full pl-10 pr-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:bg-white transition-all">
					</div>
					<p class="text-[11px] text-slate-400 mt-1.5">
						<?php esc_html_e( 'A password will be emailed to you.', 'peptide-dictionary' ); ?>
					</p>
				</div>

				<!-- Research agreement -->
				<div>
					<label class="pd-check-label">
						<input type="checkbox"
						       name="pd_agree"
						       class="pd-check-input"
						       x-model="agreeChecked"
						       @change="agreeTouched = true">
						<span class="pd-check-box"
						      :class="agreeTouched && ! agreeChecked ? 'pd-check-box--error' : ''">
							<svg viewBox="0 0 12 12" aria-hidden="true">
								<polyline points="1.5,6 4.5,9.5 10.5,2.5" stroke-linecap="round" stroke-linejoin="round"/>
							</svg>
						</span>
						<span class="pd-check-text"
						      :class="agreeTouched && ! agreeChecked ? 'pd-check-text--error' : ''">
							<?php esc_html_e( 'I certify that access is strictly for academic and laboratory research reference purposes.', 'peptide-dictionary' ); ?>
							<span style="color:#ef4444;">*</span>
						</span>
					</label>
					<!-- Inline error -->
					<p x-show="agreeTouched && !agreeChecked"
					   x-transition:enter="transition ease-out duration-150"
					   x-transition:enter-start="opacity-0 -translate-y-1"
					   x-transition:enter-end="opacity-100 translate-y-0"
					   class="mt-1.5 flex items-center gap-1.5 text-[11px] font-semibold text-red-600"
					   role="alert">
						<i data-lucide="alert-circle" class="w-3 h-3 shrink-0" aria-hidden="true"></i>
						<?php esc_html_e( 'You must confirm academic/research use to continue.', 'peptide-dictionary' ); ?>
					</p>
				</div>

				<button type="submit"
				        :style="agreeChecked ? '' : 'opacity:.45;filter:grayscale(.4);cursor:not-allowed'"
				        class="w-full py-3 bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs rounded-xl shadow-sm transition-all flex items-center justify-center gap-2">
					<?php esc_html_e( 'Create Account', 'peptide-dictionary' ); ?>
					<i data-lucide="user-check" class="w-4 h-4" aria-hidden="true"></i>
				</button>
			</form>

				<!-- ── FORGOT PASSWORD FORM ────────────────────────────────────── -->
			<form x-show="authMode === 'forgotpassword'"
			      x-transition:enter="transition ease-out duration-150"
			      x-transition:enter-start="opacity-0 translate-y-1"
			      x-transition:enter-end="opacity-100 translate-y-0"
			      method="post"
			      action="<?php echo esc_url( PD_Custom_Auth::auth_url() ); ?>"
			      class="space-y-4"
			      role="tabpanel"
			      style="display:none">

				<?php wp_nonce_field( 'pd_forgot', 'pd_forgot_nonce' ); ?>

				<div class="text-center pb-1">
					<div class="inline-flex items-center justify-center w-10 h-10 rounded-2xl bg-amber-50 border border-amber-200 text-amber-600 mb-2">
						<i data-lucide="key-round" class="w-5 h-5" aria-hidden="true"></i>
					</div>
					<h2 class="text-base font-black text-slate-900"><?php esc_html_e( 'Forgot your password?', 'peptide-dictionary' ); ?></h2>
					<p class="text-xs text-slate-500 mt-1"><?php esc_html_e( "Enter your email and we'll send a reset link.", 'peptide-dictionary' ); ?></p>
				</div>

				<div>
					<label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2" for="pd-forgot-email">
						<?php esc_html_e( 'Email or Username', 'peptide-dictionary' ); ?>
					</label>
					<div class="relative">
						<i data-lucide="mail" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true"></i>
						<input type="text" id="pd-forgot-email" name="user_login" required autocomplete="email"
						       placeholder="<?php esc_attr_e( 'researcher@lab.org', 'peptide-dictionary' ); ?>"
						       class="w-full pl-10 pr-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:bg-white transition-all">
					</div>
				</div>

				<button type="submit"
				        class="w-full py-3 bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs rounded-xl shadow-sm transition-all flex items-center justify-center gap-2">
					<?php esc_html_e( 'Send Reset Link', 'peptide-dictionary' ); ?>
					<i data-lucide="send" class="w-4 h-4" aria-hidden="true"></i>
				</button>

				<p class="text-center">
					<button type="button" @click="authMode = 'login'"
					        class="text-xs font-semibold text-brand-600 hover:text-brand-700 bg-transparent border-0 cursor-pointer">
						← <?php esc_html_e( 'Back to Sign In', 'peptide-dictionary' ); ?>
					</button>
				</p>
			</form>

			<!-- ── RESET PASSWORD FORM ──────────────────────────────────────── -->
			<?php if ( 'resetpassword' === $init_mode ) : ?>
			<form x-show="authMode === 'resetpassword'"
			      method="post"
			      action="<?php echo esc_url( PD_Custom_Auth::auth_url() ); ?>"
			      class="space-y-4"
			      style="display:none">

				<?php wp_nonce_field( 'pd_reset', 'pd_reset_nonce' ); ?>
				<input type="hidden" name="rp_key"   value="<?php echo esc_attr( $rp_key ); ?>">
				<input type="hidden" name="rp_login" value="<?php echo esc_attr( $rp_login ); ?>">

				<?php if ( $rp_key_error ) : ?>
				<div class="flex items-start gap-2 bg-red-50 border border-red-200 text-red-700 text-xs font-semibold px-4 py-3 rounded-xl">
					<i data-lucide="alert-circle" class="w-4 h-4 shrink-0 mt-0.5" aria-hidden="true"></i>
					<div>
						<div><?php echo esc_html( $error_messages[ $rp_key_error ] ?? __( 'Invalid reset link.', 'peptide-dictionary' ) ); ?></div>
						<div class="mt-1 font-normal">
							<button type="button" @click="authMode = 'forgotpassword'"
							        class="underline text-red-700 hover:text-red-900 bg-transparent border-0 cursor-pointer p-0">
								<?php esc_html_e( 'Request a new reset link →', 'peptide-dictionary' ); ?>
							</button>
						</div>
					</div>
				</div>
				<?php endif; ?>

				<div class="text-center pb-1">
					<div class="inline-flex items-center justify-center w-10 h-10 rounded-2xl bg-brand-50 border border-brand-200 text-brand-600 mb-2">
						<i data-lucide="lock-keyhole" class="w-5 h-5" aria-hidden="true"></i>
					</div>
					<h2 class="text-base font-black text-slate-900"><?php esc_html_e( 'Set your password', 'peptide-dictionary' ); ?></h2>
					<?php if ( $rp_user ) : ?>
					<p class="text-xs text-slate-500 mt-1">
						<?php echo esc_html( sprintf( __( 'Setting password for %s', 'peptide-dictionary' ), $rp_user->user_email ) ); ?>
					</p>
					<?php endif; ?>
				</div>

				<!-- New password -->
				<div>
					<label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2" for="pd-rp-pass1">
						<?php esc_html_e( 'New Password', 'peptide-dictionary' ); ?>
					</label>
					<div class="relative">
						<i data-lucide="lock" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true"></i>
						<input :type="showResetPw1 ? 'text' : 'password'"
						       id="pd-rp-pass1" name="pass1" required minlength="8" autocomplete="new-password"
						       placeholder="••••••••"
						       class="w-full pl-10 pr-10 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:bg-white transition-all">
						<button type="button" @click="showResetPw1 = !showResetPw1"
						        class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
							<i :data-lucide="showResetPw1 ? 'eye-off' : 'eye'" class="w-4 h-4" aria-hidden="true"></i>
						</button>
					</div>
				</div>

				<!-- Confirm password -->
				<div>
					<label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2" for="pd-rp-pass2">
						<?php esc_html_e( 'Confirm Password', 'peptide-dictionary' ); ?>
					</label>
					<div class="relative">
						<i data-lucide="lock" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true"></i>
						<input :type="showResetPw2 ? 'text' : 'password'"
						       id="pd-rp-pass2" name="pass2" required minlength="8" autocomplete="new-password"
						       placeholder="••••••••"
						       class="w-full pl-10 pr-10 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-800 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:bg-white transition-all">
						<button type="button" @click="showResetPw2 = !showResetPw2"
						        class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
							<i :data-lucide="showResetPw2 ? 'eye-off' : 'eye'" class="w-4 h-4" aria-hidden="true"></i>
						</button>
					</div>
				</div>

				<?php if ( ! $rp_key_error ) : ?>
				<button type="submit"
				        class="w-full py-3 bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs rounded-xl shadow-sm transition-all flex items-center justify-center gap-2">
					<?php esc_html_e( 'Save Password & Sign In', 'peptide-dictionary' ); ?>
					<i data-lucide="check" class="w-4 h-4" aria-hidden="true"></i>
				</button>
				<?php endif; ?>
			</form>
			<?php endif; ?>

	</div><!-- /.auth-card -->

		<!-- Terms notice -->
		<p class="text-center text-xs text-slate-400">
			<?php
			$terms_url  = class_exists( 'PD_Theme_Pages' ) ? PD_Theme_Pages::terms_permalink() : home_url( '/terms/' );
			$policy_url = class_exists( 'PD_Theme_Pages' ) ? PD_Theme_Pages::research_policy_permalink() : home_url( '/research-policy/' );
			printf(
				/* translators: 1: terms link, 2: policy link */
				esc_html__( 'By accessing this portal, you agree to our %1$s & %2$s.', 'peptide-dictionary' ),
				'<a href="' . esc_url( $terms_url ) . '" class="underline hover:text-slate-600">' . esc_html__( 'Terms of Service', 'peptide-dictionary' ) . '</a>',
				'<a href="' . esc_url( $policy_url ) . '" class="underline hover:text-slate-600">' . esc_html__( 'Research Policy', 'peptide-dictionary' ) . '</a>'
			);
			?>
		</p>

	</div>
</main>

<?php get_footer(); ?>
