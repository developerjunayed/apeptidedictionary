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
$init_mode   = ( isset( $_GET['mode'] ) && 'register' === $_GET['mode'] ) ? 'register' : 'login';
$redirect_to = isset( $_GET['redirect_to'] ) ? esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ) : '';
$pd_error    = isset( $_GET['pd_error'] ) ? sanitize_text_field( wp_unslash( $_GET['pd_error'] ) ) : '';
$registered  = ! empty( $_GET['pd_registered'] );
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
);

$error_text = $pd_error ? ( $error_messages[ $pd_error ] ?? __( 'An error occurred. Please try again.', 'peptide-dictionary' ) ) : '';

get_header();
?>

<main class="min-h-screen bg-slate-50 py-12 sm:py-16 px-4 sm:px-6 lg:px-8 flex items-center justify-center"
      x-data="{
          authMode: '<?php echo esc_js( $init_mode ); ?>',
          showLoginPw: false,
          showRegisterPw: false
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

			<!-- Success message (after registration) -->
			<?php if ( $registered ) : ?>
			<div class="flex items-center gap-2 bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-semibold px-4 py-3 rounded-xl">
				<i data-lucide="check-circle" class="w-4 h-4 shrink-0" aria-hidden="true"></i>
				<?php esc_html_e( 'Account created! Check your email for your password, then sign in below.', 'peptide-dictionary' ); ?>
			</div>
			<?php endif; ?>

			<!-- Error message -->
			<?php if ( $error_text ) : ?>
			<div class="flex items-center gap-2 bg-red-50 border border-red-200 text-red-700 text-xs font-semibold px-4 py-3 rounded-xl">
				<i data-lucide="alert-circle" class="w-4 h-4 shrink-0" aria-hidden="true"></i>
				<?php echo esc_html( $error_text ); ?>
			</div>
			<?php endif; ?>

			<!-- Tabs -->
			<div class="grid grid-cols-2 p-1.5 bg-slate-100/80 rounded-2xl border border-slate-200/60 text-xs font-bold" role="tablist">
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
						<a href="<?php echo esc_url( wp_lostpassword_url() ); ?>"
						   class="text-[11px] font-bold text-brand-600 hover:text-brand-700">
							<?php esc_html_e( 'Forgot password?', 'peptide-dictionary' ); ?>
						</a>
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
				<label class="flex items-center gap-2 text-xs font-medium text-slate-600 cursor-pointer pt-1">
					<input type="checkbox" name="rememberme" value="forever"
					       class="rounded border-slate-300 text-brand-500 focus:ring-brand-500">
					<?php esc_html_e( 'Keep me signed in', 'peptide-dictionary' ); ?>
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
				<label class="flex items-start gap-2 text-xs font-medium text-slate-600 cursor-pointer pt-1">
					<input type="checkbox" name="pd_agree" required
					       class="mt-0.5 rounded border-slate-300 text-brand-500 focus:ring-brand-500">
					<span>
						<?php esc_html_e( 'I certify that access is strictly for academic and laboratory research reference purposes.', 'peptide-dictionary' ); ?>
					</span>
				</label>

				<button type="submit"
				        class="w-full py-3 bg-brand-500 hover:bg-brand-600 text-white font-bold text-xs rounded-xl shadow-sm transition-all flex items-center justify-center gap-2">
					<?php esc_html_e( 'Create Account', 'peptide-dictionary' ); ?>
					<i data-lucide="user-check" class="w-4 h-4" aria-hidden="true"></i>
				</button>
			</form>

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
