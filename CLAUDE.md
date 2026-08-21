# FitBuddy — Project Knowledge Base & Guidelines for Claude Code

## 📌 Project Overview
**FitBuddy** is a web-based sports matching and community platform (ระบบจัดกิจกรรมและหาเพื่อนเล่นกีฬาออนไลน์) built for sports enthusiasts to create, find, and join sports matches, connect with friends, and chat in real-time.

---

## 🛠️ Technology Stack & Environment
* **Server-Side (Backend):** Native PHP 7.4+ (Procedural / Modular scripts)
* **Client-Side (Frontend):** HTML5, Vanilla CSS3 (Modern Dark Glassmorphism UI), JavaScript (ES6+ with Fetch API / AJAX for real-time polling)
* **Database:** MySQL 5.7+ / MariaDB 10.3+ (`InnoDB` engine, `utf8mb4_unicode_ci` charset)
* **Local Web Server:** Apache on **XAMPP** (`C:\xampp\htdocs\fitbuddy`)
* **Tunneling & Testing:** Cloudflare Tunnel (`cloudflared.exe`) for mobile HTTPS live testing
* **Default Database Config:**
  - Host: `localhost`
  - User: `root`
  - Password: `` (empty)
  - Database: `fitbuddy_db`
  - Connection script: `connect.php`

---

## 🗄️ Database Schema (`fitbuddy_db`)
The database contains **7 core tables** with `ON DELETE CASCADE` foreign keys:

1. **`users`**: Member and Admin accounts
   - `id` (PK, INT AUTO_INCREMENT)
   - `username` (VARCHAR 60, UNIQUE), `password` (VARCHAR 255, bcrypt hashed), `fullname` (VARCHAR 120), `email` (VARCHAR 120, UNIQUE), `phone` (VARCHAR 20)
   - `role` (ENUM: `'user'`, `'admin'`, default `'user'`)
   - `profile_img` (VARCHAR 255), `favorite_sport` (VARCHAR 60), `skill_level` (ENUM: `'Beginner'`, `'Intermediate'`, `'Advanced'`, `'Pro'`), `location` (VARCHAR 120), `bio` (TEXT)
   - `created_at` (DATETIME)

2. **`matches`**: Sports activities created by Hosts
   - `id` (PK, INT AUTO_INCREMENT), `user_id` (FK -> users.id, Host)
   - `sport_type` (VARCHAR 60), `title` (VARCHAR 200), `location` (VARCHAR 200)
   - `latitude`, `longitude` (DECIMAL 10,7 for Google Maps)
   - `match_date` (DATE), `match_time` (TIME)
   - `max_players` (TINYINT), `current_players` (TINYINT)
   - `details` (TEXT), `status` (ENUM: `'open'`, `'full'`, `'completed'`, `'cancelled'`)
   - `created_at` (DATETIME)

3. **`match_members`**: Membership requests and participants
   - `id` (PK, INT AUTO_INCREMENT), `match_id` (FK -> matches.id), `user_id` (FK -> users.id)
   - `status` (ENUM: `'pending'`, `'approved'`, `'rejected'`)
   - `is_read` (TINYINT 1, host notification)
   - `joined_at` (DATETIME)
   - Unique Constraint: `(match_id, user_id)`

4. **`match_chats`**: In-room group chat for approved match members
   - `id` (PK, INT AUTO_INCREMENT), `match_id` (FK -> matches.id), `user_id` (FK -> users.id)
   - `message` (TEXT), `created_at` (DATETIME)

5. **`friends`**: Social friendships
   - `id` (PK, INT AUTO_INCREMENT), `user_id` (FK -> users.id, requester), `friend_id` (FK -> users.id, receiver)
   - `status` (ENUM: `'pending'`, `'accepted'`, `'rejected'`)
   - `created_at` (DATETIME)
   - Unique Constraint: `(user_id, friend_id)`

6. **`direct_messages`**: 1-on-1 private messaging between friends
   - `id` (PK, INT AUTO_INCREMENT), `sender_id` (FK -> users.id), `receiver_id` (FK -> users.id)
   - `message` (TEXT), `is_read` (TINYINT 1), `created_at` (DATETIME)

7. **`user_photos`**: Gallery photos for user profiles
   - `id` (PK, INT AUTO_INCREMENT), `user_id` (FK -> users.id), `photo_path` (VARCHAR 255), `created_at` (DATETIME)

---

## 📂 Key Architecture & File Structure

### 1. Public & Authentication
* `index.php`: Landing page with hero banner and feature overview
* `login.php` & `register.php`: User authentication with Bcrypt password hashing (`password_hash`, `password_verify`)
* `logout.php`: Session destruction
* `onboarding.php`: First-login flow prompting user to choose sports, skill level, location, and bio

### 2. Main Member Hub
* `dashboard.php`: Main feed of active matches, search filter, avatar stacks of members, and stats
* `profile.php`: Edit user details, upload avatar, and manage profile photo gallery
* `view-profile.php`: Public profile page to inspect other players, send friend requests, or launch chat

### 3. Match Management
* `create-match.php`: Form to create sports matches with Google Maps coordinate picker
* `search-matches.php`: Live search and filtering by sport type, date, location
* `match-detail.php`: Match view showing details, member list (host approve/kick controls), and match chat room
* `join-match.php`: Member sends join request (`status='pending'`)
* `approve-member.php`: Host approves pending request (`status='approved'`, `current_players++`)
* `kick-member.php`: Host removes member (`current_players--`)
* `leave-match.php`: Member voluntarily leaves match
* `complete-match.php`: Host marks match as completed
* `delete-match.php`: Host deletes match
* `my-matches.php` & `history.php`: Matches created vs joined history

### 4. Friends & Messaging
* `friends.php`: Friend list, incoming requests, search users
* `add-friend.php` / `add-friend-ajax.php`: Send, accept, reject, or unfriend
* `chat.php`: 1-on-1 direct message interface with active chat list and real-time polling
* `send-direct-message.php`: AJAX endpoint to send DM
* `get-chat-ajax.php`: AJAX endpoint to fetch DM messages
* `get-match-chat-ajax.php`: AJAX endpoint to fetch match room chat messages
* `mark-notif-read.php`: Mark notifications as read

### 5. Admin Dashboard
* `admin-login.php`: Admin sign-in
* `admin-dashboard.php`: System analytics, counts of users, matches, and logs
* `admin-users.php`: Manage users, change roles, or delete/ban accounts
* `admin-matches.php`: Manage and delete reported or inappropriate matches

### 6. Documentation & Diagrams
* `chapter3_document.html`: Complete Chapter 3 project thesis document
* `dfd.html`: Interactive 4K DFD (Level 0, 1, 2) and Site Map presentation suite
* `fitbuddy_db.sql`: Database schema creation and sample seed data

---

## 🔒 Coding Guidelines & Best Practices for this Codebase
1. **Security & SQL:**
   - Always use Prepared Statements (`mysqli_prepare`, `mysqli_stmt_bind_param`, `mysqli_stmt_execute`) for user input to prevent SQL Injection.
   - Never store plain-text passwords; always use `password_hash($pwd, PASSWORD_DEFAULT)`.
2. **Session Authentication:**
   - Check `$_SESSION['user_id']` at the top of protected pages. If missing, redirect to `login.php`.
   - On admin pages, verify `$_SESSION['role'] === 'admin'`.
3. **Data Integrity:**
   - Respect Foreign Key Constraints (`ON DELETE CASCADE`).
4. **UI Design:**
   - Keep the Modern Dark Glassmorphism aesthetic consistent with `dashboard.php` and `theme-script.php`.
