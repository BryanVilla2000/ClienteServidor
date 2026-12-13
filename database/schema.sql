-- Script de creación de base de datos para el sistema de Gimnasio
-- Este script crea las tablas en el SERVIDOR de base de datos PostgreSQL

-- Crear base de datos (ejecutar como superusuario)
-- CREATE DATABASE gimnasio_db;
-- \c gimnasio_db;

-- Tabla de Miembros
CREATE TABLE IF NOT EXISTS members (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20),
    registration_date DATE NOT NULL DEFAULT CURRENT_DATE,
    status VARCHAR(20) DEFAULT 'active' CHECK (status IN ('active', 'inactive', 'suspended')),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabla de Clases
CREATE TABLE IF NOT EXISTS classes (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    instructor VARCHAR(100) NOT NULL,
    schedule_time TIME NOT NULL,
    schedule_days VARCHAR(50) NOT NULL, -- Ej: 'Lunes, Miércoles, Viernes'
    capacity INTEGER NOT NULL CHECK (capacity > 0),
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabla de Tipos de Membresía
CREATE TABLE IF NOT EXISTS membership_types (
    id SERIAL PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    price DECIMAL(10, 2) NOT NULL CHECK (price >= 0),
    duration_days INTEGER NOT NULL CHECK (duration_days > 0),
    description TEXT
);

-- Tabla de Pagos
CREATE TABLE IF NOT EXISTS payments (
    id SERIAL PRIMARY KEY,
    member_id INTEGER NOT NULL REFERENCES members(id) ON DELETE CASCADE,
    membership_type_id INTEGER NOT NULL REFERENCES membership_types(id),
    amount DECIMAL(10, 2) NOT NULL CHECK (amount >= 0),
    payment_date DATE NOT NULL DEFAULT CURRENT_DATE,
    payment_method VARCHAR(50) DEFAULT 'cash' CHECK (payment_method IN ('cash', 'card', 'transfer')),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insertar datos de ejemplo para tipos de membresía
INSERT INTO membership_types (name, price, duration_days, description) VALUES
    ('Mensual', 50.00, 30, 'Membresía mensual estándar'),
    ('Trimestral', 135.00, 90, 'Membresía trimestral con descuento'),
    ('Anual', 500.00, 365, 'Membresía anual con máximo descuento')
ON CONFLICT (name) DO NOTHING;

-- Insertar datos de ejemplo
INSERT INTO members (name, email, phone, registration_date) VALUES
    ('Juan Pérez', 'juan.perez@email.com', '0987654321', '2024-01-15'),
    ('María García', 'maria.garcia@email.com', '0987654322', '2024-02-20'),
    ('Carlos López', 'carlos.lopez@email.com', '0987654323', '2024-03-10')
ON CONFLICT (email) DO NOTHING;

INSERT INTO classes (name, instructor, schedule_time, schedule_days, capacity, description) VALUES
    ('Yoga Matutino', 'Ana Martínez', '08:00:00', 'Lunes, Miércoles, Viernes', 20, 'Clase de yoga para principiantes'),
    ('CrossFit', 'Pedro Rodríguez', '18:00:00', 'Martes, Jueves, Sábado', 15, 'Entrenamiento de alta intensidad'),
    ('Pilates', 'Laura Sánchez', '10:00:00', 'Lunes, Miércoles, Viernes', 18, 'Clase de pilates para fortalecimiento')
ON CONFLICT DO NOTHING;


-- =====================================================================
-- MÓDULO: GESTIONAR ALIMENTACIÓN - DIETA SEMANAL (Grupo #4)
-- Tablas del SERVIDOR de base de datos para planes de dieta semanales
-- =====================================================================

-- Tabla de Planes de Dieta (un plan semanal asignado a un miembro)
CREATE TABLE IF NOT EXISTS diet_plans (
    id SERIAL PRIMARY KEY,
    member_id INTEGER NOT NULL REFERENCES members(id) ON DELETE CASCADE,
    name VARCHAR(100) NOT NULL,
    goal VARCHAR(30) NOT NULL DEFAULT 'maintenance'
        CHECK (goal IN ('weight_loss', 'muscle_gain', 'maintenance', 'definition')),
    start_date DATE NOT NULL DEFAULT CURRENT_DATE,
    daily_calories INTEGER NOT NULL CHECK (daily_calories BETWEEN 800 AND 6000),
    notes TEXT,
    status VARCHAR(20) DEFAULT 'active' CHECK (status IN ('active', 'inactive')),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabla de Comidas de la Dieta (detalle por día de la semana y tipo de comida)
CREATE TABLE IF NOT EXISTS diet_meals (
    id SERIAL PRIMARY KEY,
    diet_plan_id INTEGER NOT NULL REFERENCES diet_plans(id) ON DELETE CASCADE,
    day_of_week SMALLINT NOT NULL CHECK (day_of_week BETWEEN 1 AND 7), -- 1 = Lunes ... 7 = Domingo
    meal_type VARCHAR(20) NOT NULL
        CHECK (meal_type IN ('breakfast', 'mid_morning', 'lunch', 'snack', 'dinner')),
    description VARCHAR(255) NOT NULL,
    calories INTEGER NOT NULL CHECK (calories BETWEEN 0 AND 3000),
    protein_g DECIMAL(6, 2) DEFAULT 0 CHECK (protein_g >= 0),
    carbs_g DECIMAL(6, 2) DEFAULT 0 CHECK (carbs_g >= 0),
    fat_g DECIMAL(6, 2) DEFAULT 0 CHECK (fat_g >= 0),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (diet_plan_id, day_of_week, meal_type)
);

CREATE INDEX IF NOT EXISTS idx_diet_plans_member ON diet_plans(member_id);
CREATE INDEX IF NOT EXISTS idx_diet_meals_plan ON diet_meals(diet_plan_id);

-- Datos de ejemplo: un plan de dieta para Juan Pérez (solo si aún no existe)
INSERT INTO diet_plans (member_id, name, goal, start_date, daily_calories, notes)
SELECT m.id, 'Plan Definición Semana 1', 'definition', CURRENT_DATE, 2200, 'Beber 2.5 litros de agua al día'
FROM members m
WHERE m.email = 'juan.perez@email.com'
  AND NOT EXISTS (SELECT 1 FROM diet_plans dp WHERE dp.name = 'Plan Definición Semana 1');

INSERT INTO diet_meals (diet_plan_id, day_of_week, meal_type, description, calories, protein_g, carbs_g, fat_g)
SELECT dp.id, v.day_of_week, v.meal_type, v.description, v.calories, v.protein_g, v.carbs_g, v.fat_g
FROM diet_plans dp
CROSS JOIN (VALUES
    (1, 'breakfast', 'Avena con frutos rojos y 2 huevos', 450, 25.00, 55.00, 14.00),
    (1, 'lunch', 'Pechuga de pollo a la plancha con arroz integral y ensalada', 650, 50.00, 70.00, 15.00),
    (1, 'dinner', 'Salmón al horno con vegetales', 550, 40.00, 20.00, 30.00),
    (2, 'breakfast', 'Yogur griego con granola y plátano', 400, 22.00, 60.00, 8.00),
    (2, 'lunch', 'Lomo de res con quinoa y brócoli', 700, 48.00, 65.00, 22.00),
    (3, 'breakfast', 'Tostadas integrales con aguacate y huevo', 420, 20.00, 40.00, 20.00)
) AS v(day_of_week, meal_type, description, calories, protein_g, carbs_g, fat_g)
WHERE dp.name = 'Plan Definición Semana 1'
ON CONFLICT (diet_plan_id, day_of_week, meal_type) DO NOTHING;


-- =====================================================================
-- MÓDULO: SERVICIOS
-- Servicios adicionales que ofrece el gimnasio
-- =====================================================================
CREATE TABLE IF NOT EXISTS services (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    category VARCHAR(30) NOT NULL
        CHECK (category IN ('personal_training', 'nutrition', 'physiotherapy', 'spa', 'evaluation', 'other')),
    price DECIMAL(10, 2) NOT NULL CHECK (price >= 0),
    duration_minutes INTEGER NOT NULL CHECK (duration_minutes BETWEEN 5 AND 480),
    description TEXT,
    status VARCHAR(20) NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'inactive')),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO services (name, category, price, duration_minutes, description) VALUES
    ('Entrenamiento personal 1 a 1', 'personal_training', 25.00, 60, 'Sesión individual con entrenador certificado'),
    ('Consulta nutricional', 'nutrition', 20.00, 45, 'Evaluación y recomendaciones de alimentación'),
    ('Sauna', 'spa', 8.00, 30, 'Acceso al sauna seco'),
    ('Evaluación física completa', 'evaluation', 15.00, 40, 'Peso, % de grasa, medidas y test de fuerza')
ON CONFLICT (name) DO NOTHING;


-- =====================================================================
-- MÓDULO: GESTIONAR CASILLEROS
-- =====================================================================
CREATE TABLE IF NOT EXISTS lockers (
    id SERIAL PRIMARY KEY,
    code VARCHAR(10) NOT NULL UNIQUE,
    zone VARCHAR(10) NOT NULL CHECK (zone IN ('men', 'women', 'mixed')),
    size VARCHAR(10) NOT NULL CHECK (size IN ('small', 'medium', 'large')),
    monthly_price DECIMAL(10, 2) NOT NULL DEFAULT 0 CHECK (monthly_price >= 0),
    status VARCHAR(20) NOT NULL DEFAULT 'available' CHECK (status IN ('available', 'occupied', 'maintenance')),
    member_id INTEGER REFERENCES members(id) ON DELETE SET NULL,
    assigned_at DATE,
    assigned_until DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    -- Un casillero ocupado siempre tiene miembro; uno libre nunca
    CHECK ((status = 'occupied') = (member_id IS NOT NULL))
);

-- Un miembro solo puede tener un casillero
CREATE UNIQUE INDEX IF NOT EXISTS idx_lockers_member ON lockers(member_id) WHERE member_id IS NOT NULL;

INSERT INTO lockers (code, zone, size, monthly_price) VALUES
    ('A-01', 'men', 'small', 5.00),
    ('A-02', 'men', 'medium', 7.00),
    ('B-01', 'women', 'small', 5.00),
    ('B-02', 'women', 'large', 10.00),
    ('C-01', 'mixed', 'medium', 7.00)
ON CONFLICT (code) DO NOTHING;


-- =====================================================================
-- MÓDULO: GESTIONAR RUTINAS DE EJERCICIOS
-- =====================================================================
CREATE TABLE IF NOT EXISTS routines (
    id SERIAL PRIMARY KEY,
    member_id INTEGER NOT NULL REFERENCES members(id) ON DELETE CASCADE,
    name VARCHAR(100) NOT NULL,
    goal VARCHAR(20) NOT NULL CHECK (goal IN ('strength', 'hypertrophy', 'endurance', 'weight_loss', 'flexibility')),
    level VARCHAR(20) NOT NULL CHECK (level IN ('beginner', 'intermediate', 'advanced')),
    days_per_week SMALLINT NOT NULL CHECK (days_per_week BETWEEN 1 AND 7),
    notes TEXT,
    status VARCHAR(20) NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'inactive')),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS routine_exercises (
    id SERIAL PRIMARY KEY,
    routine_id INTEGER NOT NULL REFERENCES routines(id) ON DELETE CASCADE,
    day_of_week SMALLINT NOT NULL CHECK (day_of_week BETWEEN 1 AND 7), -- 1 = Lunes ... 7 = Domingo
    exercise VARCHAR(100) NOT NULL,
    muscle_group VARCHAR(20) NOT NULL
        CHECK (muscle_group IN ('chest', 'back', 'legs', 'shoulders', 'arms', 'core', 'cardio', 'full_body')),
    sets SMALLINT NOT NULL CHECK (sets BETWEEN 1 AND 10),
    reps SMALLINT NOT NULL CHECK (reps BETWEEN 1 AND 100),
    rest_seconds SMALLINT NOT NULL DEFAULT 60 CHECK (rest_seconds BETWEEN 0 AND 600),
    weight_kg DECIMAL(6, 2) CHECK (weight_kg BETWEEN 0 AND 500),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_routines_member ON routines(member_id);
CREATE INDEX IF NOT EXISTS idx_routine_exercises_routine ON routine_exercises(routine_id);

INSERT INTO routines (member_id, name, goal, level, days_per_week, notes)
SELECT m.id, 'Fuerza Full Body', 'strength', 'beginner', 3, 'Calentar 10 minutos antes de cada sesión'
FROM members m
WHERE m.email = 'carlos.lopez@email.com'
  AND NOT EXISTS (SELECT 1 FROM routines r WHERE r.name = 'Fuerza Full Body');

INSERT INTO routine_exercises (routine_id, day_of_week, exercise, muscle_group, sets, reps, rest_seconds, weight_kg)
SELECT r.id, v.day_of_week, v.exercise, v.muscle_group, v.sets, v.reps, v.rest_seconds, v.weight_kg
FROM routines r
CROSS JOIN (VALUES
    (1, 'Sentadilla con barra', 'legs', 4, 8, 120, 60.00),
    (1, 'Press de banca', 'chest', 4, 8, 120, 50.00),
    (3, 'Peso muerto', 'back', 3, 6, 150, 80.00),
    (3, 'Press militar', 'shoulders', 3, 10, 90, 30.00),
    (5, 'Dominadas', 'back', 3, 8, 90, NULL),
    (5, 'Plancha abdominal (segundos)', 'core', 3, 45, 60, NULL)
) AS v(day_of_week, exercise, muscle_group, sets, reps, rest_seconds, weight_kg)
WHERE r.name = 'Fuerza Full Body'
  AND NOT EXISTS (SELECT 1 FROM routine_exercises re WHERE re.routine_id = r.id);


-- =====================================================================
-- MÓDULO: GESTIONAR ACCESOS
-- Registro de entradas/salidas. El SERVIDOR decide si el acceso se
-- permite según el estado del miembro y la vigencia de su membresía.
-- =====================================================================
CREATE TABLE IF NOT EXISTS access_logs (
    id SERIAL PRIMARY KEY,
    member_id INTEGER NOT NULL REFERENCES members(id) ON DELETE CASCADE,
    method VARCHAR(10) NOT NULL CHECK (method IN ('card', 'qr', 'manual')),
    result VARCHAR(10) NOT NULL CHECK (result IN ('granted', 'denied')),
    reason VARCHAR(150),
    check_in TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    check_out TIMESTAMP,
    CHECK (check_out IS NULL OR check_out >= check_in),
    CHECK (result = 'granted' OR check_out IS NULL)
);

CREATE INDEX IF NOT EXISTS idx_access_logs_member ON access_logs(member_id);
CREATE INDEX IF NOT EXISTS idx_access_logs_check_in ON access_logs(check_in);

-- Datos de ejemplo: Juan Pérez tiene una membresía mensual vigente
INSERT INTO payments (member_id, membership_type_id, amount, payment_date, payment_method, notes)
SELECT m.id, mt.id, mt.price, CURRENT_DATE, 'card', 'Pago de ejemplo (módulo de accesos)'
FROM members m
CROSS JOIN membership_types mt
WHERE m.email = 'juan.perez@email.com'
  AND mt.name = 'Mensual'
  AND NOT EXISTS (SELECT 1 FROM payments p WHERE p.notes = 'Pago de ejemplo (módulo de accesos)');


-- =====================================================================
-- MÓDULO: GESTIONAR PRODUCTOS DEL GYM
-- Catálogo con stock y ventas (cada venta descuenta stock en una transacción)
-- =====================================================================
CREATE TABLE IF NOT EXISTS products (
    id SERIAL PRIMARY KEY,
    sku VARCHAR(20) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    category VARCHAR(20) NOT NULL CHECK (category IN ('supplements', 'drinks', 'accessories', 'clothing')),
    price DECIMAL(10, 2) NOT NULL CHECK (price > 0),
    stock INTEGER NOT NULL DEFAULT 0 CHECK (stock >= 0),
    min_stock INTEGER NOT NULL DEFAULT 5 CHECK (min_stock >= 0),
    status VARCHAR(20) NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'inactive')),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS product_sales (
    id SERIAL PRIMARY KEY,
    product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE RESTRICT,
    member_id INTEGER REFERENCES members(id) ON DELETE SET NULL,
    quantity INTEGER NOT NULL CHECK (quantity > 0),
    unit_price DECIMAL(10, 2) NOT NULL CHECK (unit_price >= 0),
    total DECIMAL(10, 2) NOT NULL CHECK (total >= 0),
    sold_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_product_sales_product ON product_sales(product_id);

INSERT INTO products (sku, name, category, price, stock, min_stock) VALUES
    ('SUP-WHEY-01', 'Proteína Whey 2 lb', 'supplements', 35.00, 12, 5),
    ('SUP-CREA-01', 'Creatina 300 g', 'supplements', 25.00, 3, 5),
    ('BEB-AGUA-01', 'Agua 600 ml', 'drinks', 0.75, 48, 24),
    ('ACC-GUAN-01', 'Guantes de entrenamiento', 'accessories', 12.50, 8, 3),
    ('ROP-CAMI-01', 'Camiseta Dry-Fit', 'clothing', 15.00, 10, 4)
ON CONFLICT (sku) DO NOTHING;
