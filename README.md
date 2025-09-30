# Event Booking System

A full-featured event management and booking system built with Laravel 12, featuring user authentication, event CRUD operations, automated waitlist management, and email notifications.

## Features

### Core Functionality
- **User Authentication** - Secure registration and login system
- **Role-Based Access Control** - Admin/Organizer and regular user roles
- **Event Management** - Full CRUD operations for events (Admin only)
- **Event Booking** - Users can attend events with capacity limits
- **My Bookings** - Personal dashboard showing confirmed and waitlisted events

### Advanced Features
- **Automated Waitlist System**
  - Automatic waitlist when events reach capacity
  - FIFO (First-In-First-Out) queue management
  - Automatic promotion when spots become available
  - Position tracking for waitlisted users
- **Email Notifications**
  - Automated email when promoted from waitlist
  - Built with Laravel Mail and Markdown templates
- **Real-time Capacity Tracking**
  - Live attendee counts
  - Available spots display
  - Waitlist counts

### UI/UX
- **Responsive Design** - Bootstrap 5 with custom styling
- **Dark Mode** - Smooth 0.3s transitions between themes
- **Interactive Cards** - Modern event display with hover effects
- **Real-time Feedback** - Success/error messages for all actions

## Technology Stack

- **Framework:** Laravel 12.21.0
- **PHP:** 8.4.7
- **Database:** SQLite (development) / MySQL (production-ready)
- **Frontend:** Bootstrap 5, Blade templating
- **Email:** Laravel Mail with Markdown templates
- **Authentication:** Laravel Breeze

## Database Schema

### Tables

#### users
- `id` - Primary key
- `name` - User's full name
- `email` - Unique email address
- `password` - Hashed password
- `is_admin` - Boolean flag for admin/organizer role
- `timestamps`

#### events
- `id` - Primary key
- `name` - Event name
- `description` - Event details
- `event_date` - Date and time of event
- `location` - Event location
- `max_attendees` - Maximum capacity
- `created_by` - Foreign key to users (organizer)
- `timestamps`

#### event_user (Pivot Table)
- `event_id` - Foreign key to events
- `user_id` - Foreign key to users
- `timestamps`

#### event_user_waitlist (Pivot Table)
- `id` - Primary key
- `event_id` - Foreign key to events
- `user_id` - Foreign key to users
- `position` - Queue position (integer)
- `timestamps`
- Unique constraint on (event_id, user_id)

## Installation

### Prerequisites
- PHP 8.4 or higher
- Composer
- Node.js and NPM
- SQLite (or MySQL for production)

### Setup Steps

1. **Clone the repository**
```bash
git clone <repository-url>
cd event-booking-system
```

2. **Install dependencies**
```bash
composer install
npm install
npm run build
```

3. **Environment configuration**
```bash
cp .env.example .env
php artisan key:generate
```

4. **Configure database in `.env`**
```env
DB_CONNECTION=sqlite
# For SQLite, create the database file:
touch database/database.sqlite
```

5. **Configure email in `.env`**

For development (logs emails to file):
```env
MAIL_MAILER=log
MAIL_FROM_ADDRESS=noreply@yourdomain.com
MAIL_FROM_NAME="${APP_NAME}"
```

6. **Run migrations**
```bash
php artisan migrate
```

7. **Seed database (optional)**
```bash
php artisan db:seed
```

8. **Start development server**
```bash
php artisan serve
```

Visit `http://localhost:8000`

## Usage Guide

### User Roles

**Regular Users can:**
- Register and login
- View all events
- Attend events (if space available)
- Join waitlist for full events
- View their bookings and waitlist status
- Leave events or waitlists

**Admin/Organizers can:**
- All user permissions, plus:
- Create new events
- Edit their own events
- Delete their own events (if no bookings)
- View waitlist for their events

### Creating Events (Admin Only)

1. Login as an admin user
2. Click "Create New Event" on the events page
3. Fill in event details:
   - Name
   - Description
   - Date and time
   - Location
   - Maximum attendees
4. Submit to create

### Attending Events

1. Browse events on the main page
2. Click "View" on an event
3. Click "Attend Event" button
   - If space available: Immediately confirmed
   - If event full: Added to waitlist with position number

### Waitlist System

**How it works:**
1. When an event reaches capacity, new users are added to a waitlist
2. Users see their position in the queue (Position #1, #2, etc.)
3. When someone leaves, the first person on the waitlist is automatically:
   - Removed from waitlist
   - Added as a confirmed attendee
   - Sent an email notification
4. Remaining waitlist positions are automatically reordered

**Viewing Waitlist Status:**
- Users: Check "My Bookings" page to see waitlisted events
- Organizers: Access `/events/{id}/waitlist` to view full waitlist

## Key Files and Structure

### Models
- `app/Models/User.php` - User model with relationships
- `app/Models/Event.php` - Event model with waitlist logic

### Controllers
- `app/Http/Controllers/EventController.php` - Main event CRUD and booking logic

### Mail
- `app/Mail/WaitlistPromotionMail.php` - Mailable class for promotion emails
- `resources/views/emails/waitlist-promotion.blade.php` - Email template

### Views
- `resources/views/events/index.blade.php` - Events listing
- `resources/views/events/show.blade.php` - Event details
- `resources/views/events/my-bookings.blade.php` - User's bookings dashboard
- `resources/views/events/waitlist.blade.php` - Waitlist view (organizers)

### Migrations
- `database/migrations/*_create_users_table.php`
- `database/migrations/*_create_events_table.php`
- `database/migrations/*_create_event_user_table.php`
- `database/migrations/*_create_event_user_waitlist_table.php`

## API Endpoints / Routes

### Public Routes
- `GET /` - Home page
- `GET /register` - Registration form
- `GET /login` - Login form
- `POST /login` - Process login
- `POST /logout` - Logout

### Authenticated Routes
- `GET /events` - List all events
- `GET /events/create` - Create event form (admin only)
- `POST /events` - Store new event (admin only)
- `GET /events/{id}` - Show event details
- `GET /events/{id}/edit` - Edit event form (creator only)
- `PUT /events/{id}` - Update event (creator only)
- `DELETE /events/{id}` - Delete event (creator only)
- `POST /events/{id}/attend` - Attend event or join waitlist
- `DELETE /events/{id}/leave` - Leave event or waitlist
- `GET /my-bookings` - User's bookings and waitlist
- `GET /events/{id}/waitlist` - View waitlist (creator only)

## Testing

### Run All Tests
```bash
php artisan test
```

### Run Specific Test File
```bash
php artisan test tests/Unit/EventControllerUnitTest.php
php artisan test tests/Feature/WaitlistPromotionEmailTest.php
```

### Test Coverage
- Event CRUD operations
- Booking and cancellation logic
- Waitlist management
- Automatic promotion
- Email sending
- Authorization checks

## Business Rules

1. **Event Creation**: Only admin users can create events
2. **Event Modification**: Only the event creator can edit/delete their events
3. **Event Deletion**: Cannot delete events with active bookings
4. **Capacity Management**: Events enforce maximum attendee limits
5. **Waitlist Entry**: Users can only join waitlist when event is full
6. **Promotion**: First-In-First-Out (FIFO) queue system
7. **Duplicate Prevention**: Users cannot attend or waitlist the same event twice

## Dark Mode Implementation

The application features a smooth dark mode toggle with 0.3s transitions:

```css
* {
    transition: background-color 0.3s ease, color 0.3s ease;
}
```

Toggle is available in the navigation bar and persists across sessions.

## Email Configuration

The system sends automated emails for waitlist promotions. Three configuration options:

### Log Driver (Development)
Emails written to `storage/logs/laravel.log`

See `.env` configuration above for setup details.

## Troubleshooting

### Email Not Sending
- Check `.env` mail configuration
- Verify `MAIL_MAILER` is set
- For log driver: Check `storage/logs/laravel.log`
- For SMTP: Verify credentials and firewall settings

### Waitlist Not Working
- Ensure migration for `event_user_waitlist` table ran
- Check Event model has `waitlist()` relationship
- Verify `Mail` facade is imported in Event model

### Permission Denied Errors
- Check `is_admin` flag on user account
- Verify event `created_by` matches authenticated user
- Check policy authorizations

## Security Features

- Password hashing with bcrypt
- CSRF protection on all forms
- Authorization policies for event management
- SQL injection prevention via Eloquent ORM
- XSS protection via Blade escaping
- Session-based authentication

## Future Enhancements

- Event categories and filtering
- Event search functionality
- Event images/photos
- Calendar view of events
- Social sharing of events
- QR code check-ins
- Recurring events
- Payment integration
- SMS notifications
- Advanced analytics dashboard

## Credits

Built with Laravel framework and powered by:
- Bootstrap 5 for UI
- Font Awesome for icons
- Laravel Mail for email delivery
- SQLite for lightweight database