import { BrowserRouter, Outlet, Route, Routes, useLocation } from 'react-router-dom';
import { CartProvider } from './store';
import { AccountProvider } from './account';
import { ConsentProvider, usePageViewTracking } from './consent';
import { CurrencyProvider } from './currency';
import Header from './components/Header';
import Footer from './components/Footer';
import HelpAssistant from './components/HelpAssistant';
import TrustBar from './components/TrustBar';
import CartDrawer from './components/CartDrawer';
import WhatsAppButton from './components/WhatsAppButton';
import HomePage from './pages/HomePage';
import CategoryPage from './pages/CategoryPage';
import ProductPage from './pages/ProductPage';
import DesignPage from './pages/DesignPage';
import CollectionsPage from './pages/CollectionsPage';
import CollectionPage from './pages/CollectionPage';
import CraftsmanshipPage from './pages/CraftsmanshipPage';
import PowermarkPage from './pages/PowermarkPage';
import OccasionsPage from './pages/OccasionsPage';
import NriPage from './pages/NriPage';
import VerifyPage from './pages/VerifyPage';
import GoldRatePage from './pages/GoldRatePage';
import GoldExchangePage from './pages/GoldExchangePage';
import ComingSoonPage, { COMING_SOON } from './pages/ComingSoonPage';
import GrievancePage from './pages/GrievancePage';
import UnsubscribePage from './pages/UnsubscribePage';
import CheckoutPage from './pages/CheckoutPage';
import OrderSuccessPage from './pages/OrderSuccessPage';
import ShopPage from './pages/ShopPage';
import GuidePage from './pages/GuidePage';
import SimilarPage from './pages/SimilarPage';
import DesignRequestPage from './pages/DesignRequestPage';
import RateAlertPage from './pages/RateAlertPage';
import OffersPage from './pages/OffersPage';
import { JournalPage, JournalPost } from './pages/JournalPage';
import ContactPage from './pages/ContactPage';
import ConsultationPage from './pages/ConsultationPage';
import RepairPage from './pages/RepairPage';
import PolicyPage from './pages/PolicyPage';
import AccountAuth from './pages/AccountAuth';
import AccountResetPassword from './pages/AccountResetPassword';
import AccountLayout from './pages/AccountLayout';
import AccountOverview from './pages/AccountOverview';
import { AccountOrders, AccountOrderDetail } from './pages/AccountOrders';
import AccountWishlist from './pages/AccountWishlist';
import AccountAddresses from './pages/AccountAddresses';
import AdminLayout from './admin/AdminLayout';
import AdminLogin from './admin/AdminLogin';
import SetPassword from './admin/SetPassword';
import Dashboard from './admin/Dashboard';
import Products from './admin/Products';
import ProductEdit from './admin/ProductEdit';
import ProductImport from './admin/ProductImport';
import { DesignRequests, RateAlerts, Offers as OffersAdmin, Posts } from './admin/PlanAdmin';
import Orders from './admin/Orders';
import OrderDetail from './admin/OrderDetail';
import Enquiries from './admin/Enquiries';
import Settings from './admin/Settings';
import Admins from './admin/Admins';
import Reviews from './admin/Reviews';
import Consultations from './admin/Consultations';
import Repairs from './admin/Repairs';

/** Client-side navigations are not page loads, so page views are sent here. */
function RouteAnalytics() {
    usePageViewTracking(useLocation().pathname);

    return null;
}

function ShopLayout() {
    return (
        <AccountProvider>
            <CartProvider>
                <CurrencyProvider>
                <ConsentProvider>
                    <RouteAnalytics />
                    {/* First focusable element on the page: lets keyboard and
                        screen-reader users jump the header's ~20 nav links.
                        Each page supplies its own <main>, so this wraps the
                        outlet rather than adding a second landmark. */}
                    <a href="#main-content" className="skip-link">Skip to content</a>
                    <Header />
                    <CartDrawer />
                    <div id="main-content" tabIndex={-1}>
                        <Outlet />
                    </div>
                    <TrustBar />
                    <Footer />
                    <HelpAssistant />
                    <WhatsAppButton />
                </ConsentProvider>
                </CurrencyProvider>
            </CartProvider>
        </AccountProvider>
    );
}

export default function App() {
    return (
        <BrowserRouter>
            <Routes>
                {/* Storefront */}
                <Route element={<ShopLayout />}>
                    <Route path="/" element={<HomePage />} />
                    <Route path="/category/:slug" element={<CategoryPage />} />
                    <Route path="/product/:slug" element={<ProductPage />} />
                    <Route path="/design/:code" element={<DesignPage />} />
                    <Route path="/collections" element={<CollectionsPage />} />
                    <Route path="/collections/:slug" element={<CollectionPage />} />
                    <Route path="/craftsmanship" element={<CraftsmanshipPage />} />
                    <Route path="/powermark" element={<PowermarkPage />} />
                    <Route path="/occasions" element={<OccasionsPage />} />
                    <Route path="/nri" element={<NriPage />} />
                    <Route path="/verify" element={<VerifyPage />} />
                    <Route path="/gold-rate" element={<GoldRatePage />} />
                    <Route path="/gold-exchange" element={<GoldExchangePage />} />
                    <Route path="/grievance" element={<GrievancePage />} />
                    <Route path="/unsubscribe" element={<UnsubscribePage />} />
                    {Object.keys(COMING_SOON).map((slug) => <Route key={slug} path={`/${slug}`} element={<ComingSoonPage slug={slug} />} />)}
                    <Route path="/checkout" element={<CheckoutPage />} />
                    <Route path="/order-success" element={<OrderSuccessPage />} />
                    <Route path="/search" element={<ShopPage preset="search" />} />
                    <Route path="/shop" element={<ShopPage preset="all" />} />
                    <Route path="/new-arrivals" element={<ShopPage preset="new" />} />
                    <Route path="/men" element={<ShopPage preset="men" />} />
                    <Route path="/bridal" element={<ShopPage preset="bridal" />} />
                    <Route path="/coloured-diamonds" element={<ShopPage preset="coloured" />} />
                    <Route path="/ranges/:slug" element={<ShopPage preset="range" />} />
                    <Route path="/contact" element={<ContactPage />} />
                    <Route path="/consultation" element={<ConsultationPage />} />
                    <Route path="/services/repair" element={<RepairPage />} />
                    <Route path="/policies/:slug" element={<PolicyPage />} />
                    <Route path="/about" element={<PolicyPage page="about" />} />
                    <Route path="/custom-design" element={<DesignRequestPage kind="custom" />} />
                    <Route path="/services/makeover" element={<DesignRequestPage kind="makeover" />} />
                    <Route path="/gold-rate-alert" element={<RateAlertPage />} />
                    <Route path="/offers" element={<OffersPage />} />
                    <Route path="/journal" element={<JournalPage />} />
                    <Route path="/journal/:slug" element={<JournalPost />} />
                    <Route path="/faq" element={<PolicyPage page="faq" />} />
                    <Route path="/guides" element={<GuidePage />} />
                    <Route path="/similar" element={<SimilarPage />} />
                    <Route path="/account/login" element={<AccountAuth />} />
                    <Route path="/account/reset-password/:token" element={<AccountResetPassword />} />
                    <Route path="/account" element={<AccountLayout />}>
                        <Route index element={<AccountOverview />} />
                        <Route path="orders" element={<AccountOrders />} />
                        <Route path="orders/:orderNo" element={<AccountOrderDetail />} />
                        <Route path="wishlist" element={<AccountWishlist />} />
                        <Route path="addresses" element={<AccountAddresses />} />
                    </Route>
                    <Route path="*" element={<NotFound />} />
                </Route>

                {/* Admin */}
                <Route path="/admin/login" element={<AdminLogin />} />
                <Route path="/admin/set-password/:token" element={<SetPassword />} />
                <Route path="/admin" element={<AdminLayout />}>
                    <Route index element={<Dashboard />} />
                    <Route path="products" element={<Products />} />
                    <Route path="products/import" element={<ProductImport />} />
                    <Route path="products/:id" element={<ProductEdit />} />
                    <Route path="orders" element={<Orders />} />
                    <Route path="orders/:id" element={<OrderDetail />} />
                    <Route path="enquiries" element={<Enquiries />} />
                    <Route path="reviews" element={<Reviews />} />
                    <Route path="consultations" element={<Consultations />} />
                    <Route path="repairs" element={<Repairs />} />
                    <Route path="design-requests" element={<DesignRequests />} />
                    <Route path="rate-alerts" element={<RateAlerts />} />
                    <Route path="offers" element={<OffersAdmin />} />
                    <Route path="posts" element={<Posts />} />
                    <Route path="settings" element={<Settings />} />
                    <Route path="admins" element={<Admins />} />
                </Route>
            </Routes>
        </BrowserRouter>
    );
}

function NotFound() {
    return (
        <main className="max-w-xl mx-auto px-4 py-32 text-center">
            <p className="font-display text-6xl text-gold/40">404</p>
            <h1 className="font-display text-3xl mt-4">This page has wandered off</h1>
            <a href="/" className="btn-gold mt-8">Return Home</a>
        </main>
    );
}
