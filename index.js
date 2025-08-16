import React, { useState, useEffect } from 'react';
import { Users, Car, Wrench, FileText, LogOut, Plus, Edit, CheckCircle } from 'lucide-react';

const GarageManagementSystem = () => {
  const [currentUser, setCurrentUser] = useState(null);
  const [users, setUsers] = useState([
    { id: 'ADM001', username: 'admin', password: 'admin123', role: 'admin', name: 'System Admin' },
    { id: 'STF001', username: 'staff1', password: 'staff123', role: 'staff', name: 'John Doe' },
    { id: 'TEC001', username: 'tech1', password: 'tech123', role: 'technician', name: 'Mike Wilson' },
    { id: 'TEC002', username: 'tech2', password: 'tech123', role: 'technician', name: 'Sarah Johnson' }
  ]);
  const [vehicles, setVehicles] = useState([]);
  const [services, setServices] = useState([
    { id: 1, name: 'Oil Change', price: 50 },
    { id: 2, name: 'Brake Inspection', price: 80 },
    { id: 3, name: 'Tire Rotation', price: 30 },
    { id: 4, name: 'Engine Diagnostics', price: 120 },
    { id: 5, name: 'Transmission Service', price: 200 }
  ]);
  const [jobCards, setJobCards] = useState([]);
  const [loginForm, setLoginForm] = useState({ username: '', password: '' });
  const [vehicleForm, setVehicleForm] = useState({
    registration: '',
    make: '',
    model: '',
    year: '',
    customerName: '',
    customerPhone: '',
    selectedServices: [],
    technicianId: '',
    notes: ''
  });
  const [activeTab, setActiveTab] = useState('dashboard');
  const [editingJob, setEditingJob] = useState(null);

  // Generate unique IDs
  const generateId = (prefix) => {
    const timestamp = Date.now().toString().slice(-6);
    const random = Math.random().toString(36).substr(2, 3).toUpperCase();
    return `${prefix}${timestamp}${random}`;
  };

  // Login function
  const handleLogin = () => {
    const user = users.find(u => u.username === loginForm.username && u.password === loginForm.password);
    if (user) {
      setCurrentUser(user);
      setLoginForm({ username: '', password: '' });
      setActiveTab('dashboard');
    } else {
      alert('Invalid credentials');
    }
  };

  // Logout function
  const handleLogout = () => {
    setCurrentUser(null);
    setActiveTab('dashboard');
    setVehicleForm({
      registration: '',
      make: '',
      model: '',
      year: '',
      customerName: '',
      customerPhone: '',
      selectedServices: [],
      technicianId: '',
      notes: ''
    });
  };

  // Add vehicle and create job card
  const handleAddVehicle = () => {
    if (!vehicleForm.registration || !vehicleForm.customerName || vehicleForm.selectedServices.length === 0) {
      alert('Please fill in all required fields');
      return;
    }

    const vehicleId = generateId('VEH');
    const jobCardId = generateId('JOB');
    
    const newVehicle = {
      id: vehicleId,
      ...vehicleForm,
      dateAdded: new Date().toISOString(),
      addedBy: currentUser.id
    };

    const selectedServiceDetails = services.filter(s => vehicleForm.selectedServices.includes(s.id));
    const totalPrice = selectedServiceDetails.reduce((sum, service) => sum + service.price, 0);

    const newJobCard = {
      id: jobCardId,
      vehicleId,
      vehicleReg: vehicleForm.registration,
      customerName: vehicleForm.customerName,
      services: selectedServiceDetails,
      totalPrice,
      technicianId: vehicleForm.technicianId,
      technicianName: users.find(u => u.id === vehicleForm.technicianId)?.name || '',
      status: 'pending',
      createdBy: currentUser.id,
      createdAt: new Date().toISOString(),
      notes: vehicleForm.notes,
      workCompleted: false,
      recommendations: ''
    };

    setVehicles([...vehicles, newVehicle]);
    setJobCards([...jobCards, newJobCard]);
    
    // Reset form
    setVehicleForm({
      registration: '',
      make: '',
      model: '',
      year: '',
      customerName: '',
      customerPhone: '',
      selectedServices: [],
      technicianId: '',
      notes: ''
    });

    alert('Vehicle and job card created successfully!');
  };

  // Update job card (technician)
  const updateJobCard = (jobId, updates) => {
    setJobCards(jobCards.map(job => 
      job.id === jobId ? { ...job, ...updates, updatedAt: new Date().toISOString() } : job
    ));
    setEditingJob(null);
  };

  // Get technicians for dropdown
  const technicians = users.filter(u => u.role === 'technician');

  // Filter job cards based on user role
  const getVisibleJobCards = () => {
    if (currentUser.role === 'admin') {
      return jobCards;
    } else if (currentUser.role === 'technician') {
      return jobCards.filter(job => job.technicianId === currentUser.id);
    }
    return jobCards;
  };

  if (!currentUser) {
    return (
      <div className="min-h-screen bg-gray-100 flex items-center justify-center">
        <div className="bg-white p-8 rounded-lg shadow-lg w-full max-w-md">
          <div className="text-center mb-6">
            <Wrench className="mx-auto h-12 w-12 text-blue-600 mb-4" />
            <h1 className="text-2xl font-bold text-gray-900">Garage Management System</h1>
          </div>
          
          <div onSubmit={handleLogin} className="space-y-4">
            <div>
              <label className="block text-sm font-medium text-gray-700 mb-1">Username</label>
              <input
                type="text"
                value={loginForm.username}
                onChange={(e) => setLoginForm({...loginForm, username: e.target.value})}
                className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                required
              />
            </div>
            <div>
              <label className="block text-sm font-medium text-gray-700 mb-1">Password</label>
              <input
                type="password"
                value={loginForm.password}
                onChange={(e) => setLoginForm({...loginForm, password: e.target.value})}
                onKeyPress={(e) => e.key === 'Enter' && handleLogin()}
                className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                required
              />
            </div>
            <button
              type="button"
              onClick={handleLogin}
              className="w-full bg-blue-600 text-white py-2 px-4 rounded-md hover:bg-blue-700 transition duration-200"
            >
              Login
            </button>
          </div>
          
          <div className="mt-6 text-sm text-gray-600">
            <p className="font-semibold mb-2">Demo Accounts:</p>
            <p>Admin: admin / admin123</p>
            <p>Staff: staff1 / staff123</p>
            <p>Technician: tech1 / tech123</p>
          </div>
        </div>
      </div>
    );
  }

  return (
    <div className="min-h-screen bg-gray-100">
      {/* Header */}
      <header className="bg-white shadow-sm border-b">
        <div className="px-6 py-4">
          <div className="flex justify-between items-center">
            <div className="flex items-center space-x-3">
              <Wrench className="h-8 w-8 text-blue-600" />
              <h1 className="text-xl font-bold text-gray-900">Garage Management System</h1>
            </div>
            <div className="flex items-center space-x-4">
              <span className="text-sm text-gray-600">
                Welcome, {currentUser.name} ({currentUser.role})
              </span>
              <button
                onClick={handleLogout}
                className="flex items-center space-x-1 px-3 py-2 bg-red-600 text-white rounded-md hover:bg-red-700 transition duration-200"
              >
                <LogOut className="h-4 w-4" />
                <span>Logout</span>
              </button>
            </div>
          </div>
        </div>
      </header>

      {/* Navigation */}
      <nav className="bg-white border-b">
        <div className="px-6">
          <div className="flex space-x-8">
            <button
              onClick={() => setActiveTab('dashboard')}
              className={`py-4 px-2 border-b-2 font-medium text-sm ${
                activeTab === 'dashboard' 
                  ? 'border-blue-500 text-blue-600' 
                  : 'border-transparent text-gray-500 hover:text-gray-700'
              }`}
            >
              Dashboard
            </button>
            
            {(currentUser.role === 'staff' || currentUser.role === 'admin') && (
              <button
                onClick={() => setActiveTab('add-vehicle')}
                className={`py-4 px-2 border-b-2 font-medium text-sm ${
                  activeTab === 'add-vehicle' 
                    ? 'border-blue-500 text-blue-600' 
                    : 'border-transparent text-gray-500 hover:text-gray-700'
                }`}
              >
                Add Vehicle
              </button>
            )}
            
            <button
              onClick={() => setActiveTab('job-cards')}
              className={`py-4 px-2 border-b-2 font-medium text-sm ${
                activeTab === 'job-cards' 
                  ? 'border-blue-500 text-blue-600' 
                  : 'border-transparent text-gray-500 hover:text-gray-700'
              }`}
            >
              Job Cards
            </button>
            
            {currentUser.role === 'admin' && (
              <button
                onClick={() => setActiveTab('admin')}
                className={`py-4 px-2 border-b-2 font-medium text-sm ${
                  activeTab === 'admin' 
                    ? 'border-blue-500 text-blue-600' 
                    : 'border-transparent text-gray-500 hover:text-gray-700'
                }`}
              >
                Admin Panel
              </button>
            )}
          </div>
        </div>
      </nav>

      {/* Main Content */}
      <main className="p-6">
        {/* Dashboard */}
        {activeTab === 'dashboard' && (
          <div className="space-y-6">
            <h2 className="text-2xl font-bold text-gray-900">Dashboard</h2>
            
            <div className="grid grid-cols-1 md:grid-cols-4 gap-6">
              <div className="bg-white p-6 rounded-lg shadow">
                <div className="flex items-center">
                  <Car className="h-8 w-8 text-blue-600" />
                  <div className="ml-4">
                    <p className="text-sm font-medium text-gray-600">Total Vehicles</p>
                    <p className="text-2xl font-bold text-gray-900">{vehicles.length}</p>
                  </div>
                </div>
              </div>
              
              <div className="bg-white p-6 rounded-lg shadow">
                <div className="flex items-center">
                  <FileText className="h-8 w-8 text-green-600" />
                  <div className="ml-4">
                    <p className="text-sm font-medium text-gray-600">Active Jobs</p>
                    <p className="text-2xl font-bold text-gray-900">
                      {getVisibleJobCards().filter(job => !job.workCompleted).length}
                    </p>
                  </div>
                </div>
              </div>
              
              <div className="bg-white p-6 rounded-lg shadow">
                <div className="flex items-center">
                  <CheckCircle className="h-8 w-8 text-purple-600" />
                  <div className="ml-4">
                    <p className="text-sm font-medium text-gray-600">Completed Jobs</p>
                    <p className="text-2xl font-bold text-gray-900">
                      {getVisibleJobCards().filter(job => job.workCompleted).length}
                    </p>
                  </div>
                </div>
              </div>
              
              <div className="bg-white p-6 rounded-lg shadow">
                <div className="flex items-center">
                  <Users className="h-8 w-8 text-orange-600" />
                  <div className="ml-4">
                    <p className="text-sm font-medium text-gray-600">Total Revenue</p>
                    <p className="text-2xl font-bold text-gray-900">
                      ${getVisibleJobCards().reduce((sum, job) => sum + job.totalPrice, 0)}
                    </p>
                  </div>
                </div>
              </div>
            </div>
          </div>
        )}

        {/* Add Vehicle Form */}
        {activeTab === 'add-vehicle' && (currentUser.role === 'staff' || currentUser.role === 'admin') && (
          <div className="max-w-2xl">
            <h2 className="text-2xl font-bold text-gray-900 mb-6">Add New Vehicle</h2>
            
            <div onSubmit={handleAddVehicle} className="bg-white p-6 rounded-lg shadow space-y-4">
              <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-1">
                    Vehicle Registration *
                  </label>
                  <input
                    type="text"
                    value={vehicleForm.registration}
                    onChange={(e) => setVehicleForm({...vehicleForm, registration: e.target.value})}
                    className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                    required
                  />
                </div>
                
                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-1">Make</label>
                  <input
                    type="text"
                    value={vehicleForm.make}
                    onChange={(e) => setVehicleForm({...vehicleForm, make: e.target.value})}
                    className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                  />
                </div>
                
                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-1">Model</label>
                  <input
                    type="text"
                    value={vehicleForm.model}
                    onChange={(e) => setVehicleForm({...vehicleForm, model: e.target.value})}
                    className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                  />
                </div>
                
                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-1">Year</label>
                  <input
                    type="number"
                    value={vehicleForm.year}
                    onChange={(e) => setVehicleForm({...vehicleForm, year: e.target.value})}
                    className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                  />
                </div>
                
                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-1">
                    Customer Name *
                  </label>
                  <input
                    type="text"
                    value={vehicleForm.customerName}
                    onChange={(e) => setVehicleForm({...vehicleForm, customerName: e.target.value})}
                    className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                    required
                  />
                </div>
                
                <div>
                  <label className="block text-sm font-medium text-gray-700 mb-1">Customer Phone</label>
                  <input
                    type="tel"
                    value={vehicleForm.customerPhone}
                    onChange={(e) => setVehicleForm({...vehicleForm, customerPhone: e.target.value})}
                    className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                  />
                </div>
              </div>
              
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-2">
                  Services Required *
                </label>
                <div className="grid grid-cols-1 md:grid-cols-2 gap-2">
                  {services.map(service => (
                    <label key={service.id} className="flex items-center space-x-2">
                      <input
                        type="checkbox"
                        checked={vehicleForm.selectedServices.includes(service.id)}
                        onChange={(e) => {
                          if (e.target.checked) {
                            setVehicleForm({
                              ...vehicleForm,
                              selectedServices: [...vehicleForm.selectedServices, service.id]
                            });
                          } else {
                            setVehicleForm({
                              ...vehicleForm,
                              selectedServices: vehicleForm.selectedServices.filter(id => id !== service.id)
                            });
                          }
                        }}
                        className="rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                      />
                      <span className="text-sm text-gray-700">
                        {service.name} (${service.price})
                      </span>
                    </label>
                  ))}
                </div>
              </div>
              
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">
                  Assign Technician
                </label>
                <select
                  value={vehicleForm.technicianId}
                  onChange={(e) => setVehicleForm({...vehicleForm, technicianId: e.target.value})}
                  className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                >
                  <option value="">Select Technician</option>
                  {technicians.map(tech => (
                    <option key={tech.id} value={tech.id}>{tech.name}</option>
                  ))}
                </select>
              </div>
              
              <div>
                <label className="block text-sm font-medium text-gray-700 mb-1">Notes</label>
                <textarea
                  value={vehicleForm.notes}
                  onChange={(e) => setVehicleForm({...vehicleForm, notes: e.target.value})}
                  rows="3"
                  className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                />
              </div>
              
              <button
                type="button"
                onClick={handleAddVehicle}
                className="w-full bg-blue-600 text-white py-2 px-4 rounded-md hover:bg-blue-700 transition duration-200"
              >
                Add Vehicle & Create Job Card
              </button>
            </div>
          </div>
        )}

        {/* Job Cards */}
        {activeTab === 'job-cards' && (
          <div className="space-y-6">
            <h2 className="text-2xl font-bold text-gray-900">Job Cards</h2>
            
            <div className="grid gap-6">
              {getVisibleJobCards().map(job => (
                <div key={job.id} className="bg-white p-6 rounded-lg shadow">
                  <div className="flex justify-between items-start mb-4">
                    <div>
                      <h3 className="text-lg font-semibold text-gray-900">
                        Job #{job.id}
                      </h3>
                      <p className="text-sm text-gray-600">
                        Vehicle: {job.vehicleReg} | Customer: {job.customerName}
                      </p>
                    </div>
                    <div className="text-right">
                      <span className={`px-2 py-1 rounded-full text-xs font-medium ${
                        job.workCompleted 
                          ? 'bg-green-100 text-green-800' 
                          : 'bg-yellow-100 text-yellow-800'
                      }`}>
                        {job.workCompleted ? 'Completed' : 'Pending'}
                      </span>
                      <p className="text-sm text-gray-600 mt-1">
                        Total: ${job.totalPrice}
                      </p>
                    </div>
                  </div>
                  
                  <div className="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                      <h4 className="font-medium text-gray-900 mb-2">Services:</h4>
                      <ul className="text-sm text-gray-600 space-y-1">
                        {job.services.map(service => (
                          <li key={service.id}>
                            {service.name} - ${service.price}
                          </li>
                        ))}
                      </ul>
                    </div>
                    
                    <div>
                      <h4 className="font-medium text-gray-900 mb-2">Assignment:</h4>
                      <p className="text-sm text-gray-600">
                        Technician: {job.technicianName || 'Not assigned'}
                      </p>
                      <p className="text-sm text-gray-600">
                        Created: {new Date(job.createdAt).toLocaleDateString()}
                      </p>
                    </div>
                  </div>
                  
                  {job.notes && (
                    <div className="mb-4">
                      <h4 className="font-medium text-gray-900 mb-2">Notes:</h4>
                      <p className="text-sm text-gray-600">{job.notes}</p>
                    </div>
                  )}
                  
                  {job.recommendations && (
                    <div className="mb-4">
                      <h4 className="font-medium text-gray-900 mb-2">Recommendations:</h4>
                      <p className="text-sm text-gray-600">{job.recommendations}</p>
                    </div>
                  )}
                  
                  {currentUser.role === 'technician' && job.technicianId === currentUser.id && (
                    <div className="border-t pt-4">
                      {editingJob === job.id ? (
                        <div className="space-y-4">
                          <div>
                            <label className="block text-sm font-medium text-gray-700 mb-1">
                              Work Status
                            </label>
                            <select
                              value={job.workCompleted ? 'completed' : 'pending'}
                              onChange={(e) => {
                                const completed = e.target.value === 'completed';
                                updateJobCard(job.id, { workCompleted: completed });
                              }}
                              className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                            >
                              <option value="pending">Pending</option>
                              <option value="completed">Completed</option>
                            </select>
                          </div>
                          
                          <div>
                            <label className="block text-sm font-medium text-gray-700 mb-1">
                              Recommendations
                            </label>
                            <textarea
                              value={job.recommendations}
                              onChange={(e) => {
                                updateJobCard(job.id, { recommendations: e.target.value });
                              }}
                              rows="3"
                              className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                              placeholder="Add recommendations for the customer..."
                            />
                          </div>
                          
                          <button
                            onClick={() => setEditingJob(null)}
                            className="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700 transition duration-200"
                          >
                            Save Changes
                          </button>
                        </div>
                      ) : (
                        <button
                          onClick={() => setEditingJob(job.id)}
                          className="flex items-center space-x-2 px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 transition duration-200"
                        >
                          <Edit className="h-4 w-4" />
                          <span>Update Job</span>
                        </button>
                      )}
                    </div>
                  )}
                </div>
              ))}
              
              {getVisibleJobCards().length === 0 && (
                <div className="text-center py-8">
                  <FileText className="mx-auto h-12 w-12 text-gray-400 mb-4" />
                  <p className="text-gray-500">No job cards available</p>
                </div>
              )}
            </div>
          </div>
        )}

        {/* Admin Panel */}
        {activeTab === 'admin' && currentUser.role === 'admin' && (
          <div className="space-y-6">
            <h2 className="text-2xl font-bold text-gray-900">Admin Panel</h2>
            
            <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
              {/* All Users */}
              <div className="bg-white p-6 rounded-lg shadow">
                <h3 className="text-lg font-semibold text-gray-900 mb-4">System Users</h3>
                <div className="space-y-3">
                  {users.map(user => (
                    <div key={user.id} className="flex justify-between items-center p-3 bg-gray-50 rounded">
                      <div>
                        <p className="font-medium">{user.name}</p>
                        <p className="text-sm text-gray-600">
                          {user.id} | {user.role} | {user.username}
                        </p>
                      </div>
                    </div>
                  ))}
                </div>
              </div>
              
              {/* All Vehicles */}
              <div className="bg-white p-6 rounded-lg shadow">
                <h3 className="text-lg font-semibold text-gray-900 mb-4">All Vehicles</h3>
                <div className="space-y-3">
                  {vehicles.map(vehicle => (
                    <div key={vehicle.id} className="p-3 bg-gray-50 rounded">
                      <p className="font-medium">{vehicle.registration}</p>
                      <p className="text-sm text-gray-600">
                        {vehicle.make} {vehicle.model} {vehicle.year}
                      </p>
                      <p className="text-sm text-gray-600">
                        Customer: {vehicle.customerName}
                      </p>
                    </div>
                  ))}
                </div>
              </div>
            </div>
            
            {/* Revenue Summary */}
            <div className="bg-white p-6 rounded-lg shadow">
              <h3 className="text-lg font-semibold text-gray-900 mb-4">Revenue Summary</h3>
              <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div className="text-center">
                  <p className="text-2xl font-bold text-green-600">
                    ${jobCards.reduce((sum, job) => sum + job.totalPrice, 0)}
                  </p>
                  <p className="text-sm text-gray-600">Total Revenue</p>
                </div>
                <div className="text-center">
                  <p className="text-2xl font-bold text-blue-600">
                    ${jobCards.filter(job => job.workCompleted).reduce((sum, job) => sum + job.totalPrice, 0)}
                  </p>
                  <p className="text-sm text-gray-600">Completed Jobs Revenue</p>
                </div>
                <div className="text-center">
                  <p className="text-2xl font-bold text-orange-600">
                    ${jobCards.filter(job => !job.workCompleted).reduce((sum, job) => sum + job.totalPrice, 0)}
                  </p>
                  <p className="text-sm text-gray-600">Pending Jobs Revenue</p>
                </div>
              </div>
            </div>
          </div>
        )}
      </main>
    </div>
  );
};

export default GarageManagementSystem;