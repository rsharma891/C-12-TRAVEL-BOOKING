# TravelMate - Complete Travel Booking System

A full-stack travel booking platform built with PHP, MySQL, and JavaScript.

## Features

### User Features
- **Multi-Service Booking**: Trains, Buses, Flights, Cabs, Hotels
- **User Authentication**: Secure login/registration system
- **Profile Management**: Edit profile, change password
- **Booking Management**: View, confirm, and cancel bookings
- **Reviews & Ratings**: Rate and review services after booking
- **Offers & Discounts**: Apply promo codes for discounts
- **Direct Payment**: Instant booking confirmation

### Admin Features
- **Dashboard**: Overview with stats and charts
- **Manage Services**: CRUD for trains, buses, flights, cabs, hotels
- **Booking Management**: View and manage all bookings
- **User Management**: Manage user accounts
- **Offers Management**: Create and manage discount offers
- **Reviews Management**: Moderate user reviews
- **Reports**: Revenue and booking analytics

## Tech Stack

- **Backend**: PHP 8.x
- **Database**: MySQL 8.x
- **Frontend**: HTML5, CSS3, JavaScript (jQuery)
- **Charts**: Chart.js
- **Icons**: Font Awesome 6

## Installation

### Prerequisites
- PHP 8.0 or higher
- MySQL 8.0 or higher
- Apache/Nginx web server
- Laragon/XAMPP/WAMP (recommended)

### Setup Steps

1. **Clone/Download the project**
   ```
   Place in: C:\laragon\www\travelmate1
   ```

2. **Create Database**
   - Open phpMyAdmin
   - Create database: `travelmate_db`
   - Import: `database/travelmate_db (2).sql`

3. **Configure Database**
   - Edit `config/database.php`
   - Update credentials if needed:
     ```php
     define('DB_HOST', 'localhost');
     define('DB_NAME', 'travelmate_db');
     define('DB_USER', 'root');
     define('DB_PASS', 'root123');
     ```

4. **Setup Tables**
   - Visit: `http://localhost/travelmate1/database/setup_tables.php`
   - This creates: bookings, payments, reviews, routes, offers tables

5. **Access Application**
   - Frontend: `http://localhost/travelmate1/frontend/index.php`
   - Admin: `http://localhost/travelmate1/admin/admin-login.php`

## Default Credentials

### Admin Account
- Email: `admin@travelmate.com`
- Password: `password` (or check database)

### Test User
- Register a new account or check existing users in database

## Project Structure

```
travelmate1/
├── admin/              # Admin panel pages
│   ├── includes/       # Admin sidebar
│   └── *.php          # Admin management pages
├── api/               # REST API endpoints
│   ├── admin/         # Admin APIs
│   └── *.php         # Public APIs
├── assets/            # Static assets
│   ├── css/          # Stylesheets
│   └── js/           # JavaScript files
├── config/            # Configuration files
│   ├── database.php  # DB connection
│   ├── helpers.php   # Helper functions
│   └── session.php   # Session management
├── database/          # SQL files
│   ├── setup_tables.php
│   └── *.sql
└── frontend/          # User-facing pages
    ├── includes/      # Header/Footer
    └── *.php         # Frontend pages
```

## Key Features Explained

### 1. Booking System
- Unified booking table for all services
- Support for trains, buses, flights, cabs, hotels
- Status tracking: Pending → Confirmed → Cancelled

### 2. Payment System
- Direct payment confirmation (no gateway)
- Automatic booking confirmation
- Payment records with transaction references

### 3. Offers System
- Percentage or fixed amount discounts
- Minimum amount requirements
- Usage limits and expiry dates
- Promo code validation

### 4. Review System
- Star ratings (1-5)
- Text reviews
- Only confirmed bookings can be reviewed
- Average rating calculation

## API Endpoints

### Public APIs
- `GET /api/search.php` - Search services
- `GET /api/offers.php` - List active offers
- `POST /api/booking.php` - Create booking
- `POST /api/payment.php` - Confirm payment
- `POST /api/reviews.php` - Submit review

### Admin APIs
- `/api/admin/users.php` - User management
- `/api/admin/bookings.php` - Booking management
- `/api/admin/offers.php` - Offers management
- `/api/admin/reports.php` - Analytics

## Database Tables

1. **users** - User accounts
2. **bookings** - All bookings
3. **payments** - Payment records
4. **reviews** - User reviews
5. **offers** - Discount offers
6. **trains** - Train services
7. **buses** - Bus services
8. **flights** - Flight services
9. **cabs** - Cab services
10. **hotels** - Hotel listings
11. **routes** - Route information

## Security Features

- CSRF token protection
- Session management with timeout
- SQL injection prevention (PDO prepared statements)
- XSS protection (HTML sanitization)
- Password validation
- Login authentication guards

## Troubleshooting

### Common Issues

1. **Database connection error**
   - Check credentials in `config/database.php`
   - Ensure MySQL is running

2. **Tables not found**
   - Run `database/setup_tables.php`
   - Import SQL files manually

3. **Session errors**
   - Clear browser cookies
   - Check PHP session configuration

4. **Booking errors**
   - Ensure all required tables exist
   - Check foreign key constraints

## Future Enhancements

- Real payment gateway integration (Razorpay/Stripe)
- Email notifications
- SMS alerts
- Advanced search filters
- Booking history export
- Multi-language support
- Mobile app

## Support

For issues or questions:
- Check database setup
- Verify all tables exist
- Review error logs in browser console
- Check PHP error logs

## License

This project is for educational purposes.

## Credits

Developed as a complete travel booking management system.
