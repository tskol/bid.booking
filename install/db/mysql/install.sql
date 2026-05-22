create table if not exists bxd_booking_price (
	ID int not null auto_increment,
	SITE_ID char(2) null,
	IBLOCK_ID int not null default '0',
	SECTION_ID VARCHAR(1000) null,
	ACTIVE int null default 1,
	SORT int not null default '100',
	PRICE varchar(255) null,
	primary key (ID)
);

create table if not exists bxd_booking_price_condition_group_price (
	ID int not null auto_increment,
	GROUP_ID int,
	PRICE_ID int,
	primary key (ID)
);

create table if not exists bxd_booking_price_condition_group (
	ID int not null auto_increment,
	GROUP_ID int null,
	LEFT_MARGIN int null,
	RIGHT_MARGIN int null,
	DEPTH int null,
	`LOGIC` int,
	primary key (ID)
);

create table if not exists bxd_booking_price_condition (
	ID int not null auto_increment,
	GROUP_ID int null,
  TYPE int null,
  VALUE varchar(255) null,
  COMPARE varchar(255) null,
	primary key (ID)
);